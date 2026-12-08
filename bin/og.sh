#!/bin/zsh
# usage: bin/og.sh <slug> <kicker> <title> <sub> <path>  -> wp-secure-site/assets/og/<slug>.png (1200x630)
cd "$(dirname $0)/.."
T=$(mktemp -d)/og.html
python3 - "$@" > $T <<'PY'
import sys,html
s,k,t,sub,p=sys.argv[1:6]
x=open('bin/og-template.html').read()
x=x.replace('__MARK__','file://'+__import__('os').path.abspath('wp-secure-site/assets/brand/mark.svg'))
for a,b in (('__KICK__',k),('__TITLE__',t),('__SUB__',sub),('__PATH__',p)): x=x.replace(a,html.escape(b))
print(x)
PY
"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --disable-gpu --hide-scrollbars --allow-file-access-from-files --window-size=1200,630 --screenshot=$PWD/wp-secure-site/assets/og/$1.png file://$T >/dev/null 2>&1
