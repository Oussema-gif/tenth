"""Compose marketplace images from screenshots of the live synthetic demo."""
from pathlib import Path
from subprocess import check_output
from zipfile import ZipFile, ZIP_DEFLATED
from PIL import Image, ImageDraw, ImageFont, ImageOps

ROOT = Path(__file__).resolve().parents[2]
DEST = ROOT / 'Commercial' / 'graphics'
SOURCE = ROOT / 'Documentation' / 'images'
DEST.mkdir(exist_ok=True)
FONT = '/usr/share/fonts/dejavu-sans-fonts/DejaVuSans.ttf'
BOLD = '/usr/share/fonts/dejavu-sans-fonts/DejaVuSans-Bold.ttf'
SERIF = check_output(['fc-match','-f','%{file}','serif'], text=True)

def typeface(path, size):
    return ImageFont.truetype(path, size)

def panel(image, name, bounds):
    screen = Image.open(SOURCE / f'{name}.png').convert('RGB')
    screen.thumbnail(bounds[2:], Image.Resampling.LANCZOS)
    x, y = bounds[:2]
    draw = ImageDraw.Draw(image)
    draw.rounded_rectangle((x-9,y-9,x+screen.width+9,y+screen.height+9),16,fill='#fffdf6')
    image.paste(screen,(x,y))

cover = Image.new('RGB',(1600,800),'#1b392e')
draw = ImageDraw.Draw(cover)
draw.rectangle((38,38,1562,762),outline='#678373',width=2)
draw.text((82,132),'TENTH',font=typeface(BOLD,34),fill='#d5e9ad')
draw.text((82,232),'Every visit\ncounts.',font=typeface(SERIF,91),fill='#fff8e7',spacing=-1)
draw.text((86,490),'Digital loyalty cards\nand rewards for independent shops.',font=typeface(FONT,29),fill='#d9e3d6',spacing=12)
panel(cover,'merchant-dashboard',(638,133,810,530))
panel(cover,'customer-wallet',(1334,355,181,380))
cover.save(DEST/'cover-1600x800.png')
cover.resize((800,400),Image.Resampling.LANCZOS).save(DEST/'cover-800x400.png')
Image.open(ROOT/'public/brand/icon-512.png').resize((200,200),Image.Resampling.LANCZOS).save(DEST/'icon-200x200.png')
gutter = [
    ('home-desktop','Digital loyalty, built for the counter','Public website'),
    ('merchant-dashboard','See repeat visits in one place','Merchant overview'),
    ('card-designer','Build a card your regulars remember','Card designer'),
    ('customer-wallet','Collect the cards you use','Mobile customer wallet'),
    ('staff-scanner','Keep the line moving','Staff scanner'),
    ('rewards','Track what customers earn','Rewards and redemption'),
    ('merchant-arabic-dark','Switch language and appearance','Arabic with dark theme'),
    ('operator-console','Manage a private loyalty platform','Operator console'),
    ('installer','Start with your own database','Web installation'),
]
with ZipFile(DEST/'codester-screenshots.zip','w',ZIP_DEFLATED) as archive:
    for number,(file,title,label) in enumerate(gutter,1):
        src = SOURCE/f'{file}.png'
        if not src.exists():
            continue
        bg = ('#f1ecdb','#e8efda','#e8ded0','#dbe7de')[number%4]
        canvas = Image.new('RGB',(1600,1000),bg)
        draw = ImageDraw.Draw(canvas)
        draw.text((64,58),'TENTH  /  '+label.upper(),font=typeface(BOLD,22),fill='#244637')
        draw.text((63,106),title,font=typeface(SERIF,55),fill='#1b392e')
        panel(canvas,file,(530 if file in {'customer-wallet','staff-scanner'} else 77,209,1446,730))
        jpeg = DEST / f'{number:02d}-{file}.jpg'
        canvas.save(jpeg,quality=91,optimize=True)
        archive.write(jpeg,jpeg.name)
social = ImageOps.pad(cover,(1200,630),color='#1b392e')
social.save(DEST/'social-1200x630.png')
