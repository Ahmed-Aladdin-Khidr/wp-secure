/* aladdinpop session tagging (shared by every site we own; inline after the gtag() stub, before GTM loads).
 * - Own devices: open any page once with ?ap_internal=1 on each of your devices/browsers (=0 undoes it).
 *   Then every hit carries traffic_type=internal (GA4 internal-traffic filter) and ap_int=1 (report filter).
 * - ap_sid: random id per tab session; ap_vid: random id per browser (no personal data, no fingerprinting).
 * - time_mark: fired at 10/30/60/180/600 s of VISIBLE time with param ap_sec, so reports can keep only
 *   sessions that stayed long enough (drops most bots).
 * Register in GA Admin > Custom definitions (event scope): ap_sid, ap_vid, ap_int, ap_sec. */
(function(){try{
var q=location.search.match(/[?&]ap_internal=([01])/);if(q)localStorage.setItem('ap_int',q[1]);
var int=localStorage.getItem('ap_int')==='1';
var r=function(){return Math.random().toString(36).slice(2,10)};
var vid=localStorage.getItem('ap_vid')||r();localStorage.setItem('ap_vid',vid);
var sid=sessionStorage.getItem('ap_sid')||(Date.now().toString(36)+r());sessionStorage.setItem('ap_sid',sid);
var p={ap_sid:sid,ap_vid:vid,ap_int:int?'1':'0'};if(int)p.traffic_type='internal';
gtag('set',p);gtag('set','user_properties',{ap_int:int?'1':'0'});
var marks=[10,30,60,180,600],sec=+(sessionStorage.getItem('ap_sec')||0),i=0;while(i<marks.length&&sec>=marks[i])i++;
setInterval(function(){if(document.visibilityState!=='visible')return;sec++;sessionStorage.setItem('ap_sec',sec);
 if(i<marks.length&&sec>=marks[i]){gtag('event','time_mark',{ap_sec:marks[i]});i++;}},1000);
}catch(e){}})();
