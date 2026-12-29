import json, math, random
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont, ImageFilter
root=Path(__file__).resolve().parents[1]
assets=root/'wp-content/plugins/mam-xanh-catalog/data/images'
assets.mkdir(parents=True,exist_ok=True)
fontpath='/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'
if not Path(fontpath).exists(): fontpath='/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf'
def font(n): return ImageFont.truetype(fontpath,n)
groups=[('Rau mầm','rau-mam',['Rau mầm rau muống','Rau mầm củ cải trắng','Rau mầm đậu Hà Lan','Rau mầm cải ngọt','Rau mầm củ cải đỏ','Rau mầm hướng dương'],'Những mầm xanh nhỏ cho góc vườn mỗi ngày.'),('Rau gia vị','rau-gia-vi',['Húng quế','Rau mùi','Thì là','Tía tô','Hành lá','Hẹ','Kinh giới','Bạc hà','Cần tây'],'Gieo một chút hương thơm cho bữa cơm nhà.'),('Rau ăn lá','rau-an-la',['Cải xanh','Cải ngọt','Cải thìa','Cải bó xôi','Xà lách xanh','Xà lách tím','Rau dền đỏ','Rau dền xanh','Mồng tơi','Cải xoăn','Cải cúc','Cải bẹ trắng'],'Một khu vườn xanh từ những loại rau quen thuộc.'),('Rau ăn củ','rau-an-cu',['Cà rốt','Củ cải trắng','Củ cải đỏ','Củ dền','Su hào','Củ cải tím','Hành củ','Củ cải tròn'],'Khám phá những sắc màu ẩn mình trong đất.'),('Rau ăn quả','rau-an-qua',['Cà chua bi','Cà chua đỏ','Dưa leo','Bí đỏ','Bí xanh','Mướp hương','Khổ qua','Cà tím','Đậu đũa','Đậu bắp','Ớt ngọt','Dưa lưới'],'Nuôi niềm vui qua từng mùa cây ra trái.'),('Hạt giống hoa','hat-giong-hoa',['Cúc vàng','Hướng dương','Đồng tiền','Vạn thọ','Cánh bướm','Mào gà','Dạ yến thảo','Cúc họa mi'],'Gieo những sắc hoa, làm dịu một ngày bận rộn.')]
# Original botanical drawings are generic, visibly marked DEMO; no product packaging or provenance claim.
def botanical(draw,cx,cy,kind,scale=1,seed=1):
    rng=random.Random(seed)
    green=['#3e7444','#548c4b','#709d52','#2b6240','#8caf64']
    def box(x,y,w,h): return (cx+x*scale,cy+y*scale,cx+(x+w)*scale,cy+(y+h)*scale)
    if kind=='root':
        draw.polygon([(cx-25*scale,cy-60*scale),(cx+26*scale,cy-60*scale),(cx+4*scale,cy+115*scale)],fill='#df873c')
        for i in range(6):
            a=-2.7+i*.42
            x=cx+math.cos(a)*100*scale;y=cy-70*scale+math.sin(a)*100*scale
            draw.line((cx,cy-55*scale,x,y),fill=green[i%5],width=max(2,int(8*scale)))
            draw.ellipse((x-16*scale,y-40*scale,x+16*scale,y+20*scale),fill=green[i%5])
    elif kind=='fruit':
        for dx,dy in [(-40,0),(40,15),(5,-50)]:
            draw.ellipse(box(dx-45,dy-45,90,100),fill='#d96743',outline='#bf5735',width=max(1,int(2*scale)))
            x=cx+dx*scale;y=cy+(dy-40)*scale
            for i in range(5):
                a=i*math.pi*2/5
                draw.polygon([(x,y),(x+math.cos(a)*26*scale,y+math.sin(a)*20*scale),(x+math.cos(a+.6)*7*scale,y+math.sin(a+.6)*7*scale)],fill=green[0])
    elif kind=='flower':
        for k,(dx,dy) in enumerate([(-65,0),(30,-55),(85,45)]):
            x=cx+dx*scale;y=cy+dy*scale
            draw.line((cx,cy+130*scale,x,y),fill=green[0],width=max(1,int(5*scale)))
            for i in range(12):
                a=i*math.pi/6
                px=x+math.cos(a)*30*scale;py=y+math.sin(a)*30*scale
                draw.ellipse((px-15*scale,py-20*scale,px+15*scale,py+20*scale),fill=['#e8ae43','#e5c65d','#e99f65'][k])
            draw.ellipse((x-17*scale,y-17*scale,x+17*scale,y+17*scale),fill='#75502f')
    else:
        count=14 if kind=='sprout' else 9
        for i in range(count):
            dx=rng.randint(-90,90);dy=rng.randint(-95,30)
            draw.line((cx,cy+105*scale,cx+dx*scale,cy+dy*scale),fill=green[i%5],width=max(2,int(4*scale)))
            w=rng.randint(15,30) if kind=='sprout' else rng.randint(25,48)
            h=w*1.6
            draw.ellipse(box(dx-w,dy-h,w*2,h*2),fill=green[i%5])
            draw.line((cx+dx*scale,cy+(dy+h*.6)*scale,cx+dx*scale,cy+(dy-h*.5)*scale),fill='#b2c991',width=max(1,int(1.5*scale)))
products=[]; cats=[]
for g,(name,slug,names,description) in enumerate(groups):
    kind=['sprout','leaf','leaf','root','fruit','flower'][g]
    cats.append(dict(name=name,slug=slug,description=description,image=f'category-{slug}.png'))
    img=Image.new('RGB',(480,480),'#edf2e6'); d=ImageDraw.Draw(img)
    botanical(d,240,240,kind,1.2,g+1); d.text((240,445),'DEMO',font=font(14),fill='#5b6c60',anchor='mm');img.save(assets/f'category-{slug}.png',optimize=True)
    for i,title in enumerate(names):
        sku=f'DEMO-{g+1:02}-{i+1:02}'
        filename=sku.lower()+'.png'
        img=Image.new('RGB',(600,600),['#edf1e7','#eceee4','#f1f0e5'][i%3]);d=ImageDraw.Draw(img)
        # A clearly fictional editorial seed packet.
        d.rounded_rectangle((115,50,493,567),radius=8,fill='#d8ddcf')
        d.rounded_rectangle((108,43,486,560),radius=7,fill='#fbfcf6',outline='#cad3bf',width=2)
        d.rectangle((109,44,485,128),fill='#245b3b')
        d.text((297,81),'MẦM XANH',font=font(28),fill='white',anchor='mm')
        d.text((297,110),'HẠT GIỐNG • BẢN MẪU',font=font(12),fill='#dce8d2',anchor='mm')
        d.ellipse((156,154,438,436),fill='#edf2e5')
        botanical(d,297,292,kind,.81,g*100+i)
        # Generic botanical art is not asserted to depict a particular cultivar.
        label=title.upper();words=label.split();lines=['']
        for word in words:
            candidate=(lines[-1]+' '+word).strip()
            if d.textlength(candidate,font=font(19))>330: lines.append(word)
            else: lines[-1]=candidate
        for j,line in enumerate(lines):d.text((297,468+j*25),line,font=font(19),fill='#245b3b',anchor='mm')
        d.line((146,526,448,526),fill='#c8d2bb',width=1)
        d.text((297,544),'DEMO • MINH HỌA NHÓM CÂY',font=font(11),fill='#67765f',anchor='mm')
        img.save(assets/filename,optimize=True)
        products.append(dict(title='Hạt giống '+title[0].lower()+title[1:],slug=sku.lower(),sku=sku,category=slug,image=filename))
# Hero: original landscape illustration, text is kept in HTML; left half intentionally quiet.
for variant in range(3):
    im=Image.new('RGB',(1800,850),'#eaf1e2');d=ImageDraw.Draw(im)
    d.ellipse((1110,-240,1990,640),fill='#dce8cd')
    d.ellipse((1410,70,1580,240),fill='#f2dda4')
    d.polygon([(650,550),(1120,280),(1500,480),(1800,320),(1800,850),(650,850)],fill='#bdcfaa')
    d.polygon([(720,730),(1150,480),(1800,610),(1800,850),(720,850)],fill='#7e9f70')
    # Greenhouse outline and rows.
    d.line([(1050,515),(1050,350),(1260,200),(1470,350),(1470,575)],fill='#587b58',width=5)
    d.line([(1050,350),(1470,350),(1260,200),(1260,540)],fill='#83a277',width=4)
    for a in range(6):
        x=870+a*170
        d.polygon([(x,850),(x+75,850),(1390+a*75,570),(1360+a*75,560)],fill=['#547747','#416a3f','#668a51'][a%3])
    for k in range(8):
        x=970+k*104;y=650+(k%2)*45
        botanical(d,x,y,['leaf','sprout','flower'][variant],.6,k+variant*9)
    # Large plant in terracotta pot, foreground.
    d.polygon([(1460,620),(1680,620),(1645,815),(1490,815)],fill='#bc754b')
    d.rounded_rectangle((1445,600,1694,642),radius=10,fill='#d39261')
    botanical(d,1560,440,['leaf','sprout','flower'][variant],1.65,42+variant)
    d.text((1740,815),'DEMO / ORIGINAL ILLUSTRATION',font=font(13),fill='#284e31',anchor='rm')
    im.save(assets/f'hero-{variant+1}.jpg',quality=90,optimize=True)
# About illustration crops the lively side of a hero to keep it descriptive.
im=Image.open(assets/'hero-1.jpg').crop((850,100,1800,850));im.save(assets/'about.jpg',quality=90,optimize=True)
(root/'wp-content/plugins/mam-xanh-catalog/data/demo-products.json').write_text(json.dumps(dict(categories=cats,products=products),ensure_ascii=False,indent=2)+'\n')
print(f'Created {len(cats)} categories, {len(products)} products, {len(list(assets.iterdir()))} original images.')
