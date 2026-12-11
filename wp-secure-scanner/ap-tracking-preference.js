/* One-year analytics opt-out: ?ap_notrack=1; undo: ?ap_notrack=0.
 * Run before any analytics setup or loader. The cookie shares the preference
 * across personal aladdinpop.com subdomains that implement this gate.
 * localStorage is a fallback for this origin when cookies are unavailable.
 */
(function(){
var key='ap_tracking',now=Date.now(),year=365*24*60*60*1000;
var parse=function(v){var m=/^([01])\.(\d+)$/.exec(v||'');return m&&+m[2]>now?{allow:m[1]==='1',until:+m[2]}:null;};
var q=/(?:^|[?&])ap_notrack=([01])(?:&|$)/.exec(location.search),saved=null,cookie=null;
try{var m=document.cookie.match(/(?:^|;\s*)ap_tracking=([01]\.\d+)(?:;|$)/);cookie=parse(m&&m[1]);}catch(e){}
try{saved=parse(localStorage.getItem(key));}catch(e){}
var preference=cookie||saved;
if(q){preference={allow:q[1]==='0',until:now+year};
 var value=(preference.allow?'1':'0')+'.'+preference.until;
 try{localStorage.setItem(key,value);}catch(e){}
 var own=/^(?:www\.|secure\.|bloom\.|booking\.|markets\.|ui\.)?aladdinpop\.com$/i.test(location.hostname);
 try{document.cookie=key+'='+value+'; Max-Age=31536000; Path=/; SameSite=Lax'+(own?'; Domain=aladdinpop.com':'')+(location.protocol==='https:'?'; Secure':'');}catch(e){}
}else if(cookie){try{localStorage.setItem(key,(cookie.allow?'1':'0')+'.'+cookie.until);}catch(e){}}
else if(!saved){try{localStorage.removeItem(key);}catch(e){}}
window.apTrackingDisabled=!!preference&&!preference.allow;
if(window.apTrackingDisabled){window.gtag=window.track=window.wpsTrack=function(){};}
})();
