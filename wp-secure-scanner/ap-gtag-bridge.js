/* Forward shared session defaults explicitly on first-party gtag events.
 * Load after the gtag stub, before ap-session.js. Then send ONE explicit page_view
 * with send_to set to the GA measurement ID. Automatic initial page_view is off.
 * ap-session.js remains the source of IDs, device flags and visible-time marks.
 * Google's internally generated enhanced-measurement events do not use this wrapper.
 */
(function(){
var send=window.gtag,defaults={};if(typeof send!=='function')return;
window.gtag=function(){var a=Array.prototype.slice.call(arguments);
if(a[0]==='set'&&a[1]&&typeof a[1]==='object'&&a[1].ap_sid)defaults=a[1];
if(a[0]==='event')a[2]=Object.assign({},defaults,a[2]||{});
return send.apply(this,a);};
gtag('set','send_page_view',false);
})();
