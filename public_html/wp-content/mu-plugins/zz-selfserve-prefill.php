<?php
/**
 * Plugin Name: Self-serve add-listing prefill (8 Dec 2026)
 * Description: Lets the support auto-reply send a link to the add-listing form with the business details already filled in
 *   (?pf_name=&pf_addr=&pf_city=&pf_zip=&pf_phone=&pf_web=&pf_email=). Browser-side only: it fills EMPTY fields and shows a note.
 *   It never submits anything, never touches the anti-spam clock/hidden fields, and listings still go in as pending for approval.
 *   If the visitor must sign in first, the details are kept in the browser for 2 hours and filled in when they open the form again.
 * Undo: delete this file (listed in /root/bk/selfserve-listing-replies-20261208/UNDO.sh).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	$host = strtolower( preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	// per site: form path => [ pf key => input name ]
	$dir  = array( 'name' => 'listing_title', 'addr' => 'address', 'phone' => 'phone', 'web' => 'website', 'email' => 'email' );
	$maps = array(
		'localusa.app'         => array( '/add-listing/',    $dir ),
		'localaus.xyz'         => array( '/add-listing/',    $dir ),
		'australiaweb.net'     => array( '/add-listing/',    $dir ),
		'ausstay.app'          => array( '/list-your-stay/', array( 'name' => 'title', 'addr' => 'address', 'city' => 'town', 'zip' => 'postcode', 'phone' => 'phone', 'web' => 'web', 'email' => 'email' ) ),
		'beautytherapy.app'    => array( '/list-your-service/', array( 'name' => 'title', 'addr' => 'address', 'city' => 'city', 'phone' => 'phone', 'web' => 'web', 'email' => 'email' ) ),
		'massagetherapy.place' => array( '/list-your-service/', array( 'name' => 'title', 'addr' => 'address', 'city' => 'city', 'phone' => 'phone', 'web' => 'web', 'email' => 'email' ) ),
		'therapies.place'      => array( '/list-your-service/', array( 'name' => 'title', 'addr' => 'address', 'city' => 'city', 'phone' => 'phone', 'web' => 'web', 'email' => 'email' ) ),
		'findacarer.app'       => array( '/list-your-service/', array( 'name' => 'title', 'city' => 'city', 'phone' => 'phone', 'web' => 'web', 'email' => 'email' ) ),
	);
	if ( empty( $maps[ $host ] ) ) { return; }
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( ! preg_match( '#' . preg_quote( $maps[ $host ][0], '#' ) . '(?:[a-z]{2}/)?$#i', $path ) && false === strpos( $path, rtrim( $maps[ $host ][0], '/' ) ) ) { return; }
	$map = wp_json_encode( $maps[ $host ][1] );
	?>
<script id="ss-prefill">
(function(){
var MAP=<?php echo $map; ?>,KEY='ss_pf_v1',TTL=7200000;
function qs(){var o={},p=new URLSearchParams(location.search);['name','addr','city','zip','phone','web','email'].forEach(function(k){var v=p.get('pf_'+k);if(v)o[k]=v.replace(/[\u0000-\u001f<>]/g,'').slice(0,200);});return o;}
var d=qs(),has=Object.keys(d).length;
if(has){try{localStorage.setItem(KEY,JSON.stringify({t:Date.now(),d:d}));}catch(e){}}
else{try{var s=JSON.parse(localStorage.getItem(KEY)||'null');if(s&&Date.now()-s.t<TTL){d=s.d;has=Object.keys(d).length;}else if(s){localStorage.removeItem(KEY);}}catch(e){}}
if(!has)return;
var done=false,note=null;
function field(n){return document.querySelector('form [name="'+n+'"]');}
function fill(){
 var title=field(MAP.name);
 if(!title){ if(!note&&!done&&document.querySelector('.directorist-alert')){ addNote('Please sign in first (Google or email). Your business details are saved on this device for 2 hours and will be filled in when you open this page again after signing in.'); } return false; }
 var n=0;
 Object.keys(MAP).forEach(function(k){var el=field(MAP[k]);if(el&&d[k]&&!el.value){el.value=d[k];['input','change'].forEach(function(ev){el.dispatchEvent(new Event(ev,{bubbles:true}));});n++;}});
 if(n){addNote('We filled in some details from your email: '+n+' field'+(n>1?'s':'')+'. Please check them, add anything missing, then press the submit button yourself. New listings are checked by our team before they appear.');}
 done=true;return true;
}
function addNote(t){
 if(note){note.textContent=t;return;}
 note=document.createElement('div');note.setAttribute('role','status');
 note.style.cssText='margin:12px 0;padding:12px 14px;border:1px solid #9bd3b0;background:#effaf3;border-radius:6px;font-size:15px;line-height:1.4;color:#14532d';
 note.textContent=t;var f=title_form()||document.querySelector('main,.entry-content,body');f.parentNode.insertBefore(note,f);
}
function title_form(){var t=field(MAP.name);return t?t.closest('form'):document.querySelector('.directorist-alert');}
var tries=0,iv=setInterval(function(){tries++;if(fill()||tries>25){clearInterval(iv);}},400);
document.addEventListener('DOMContentLoaded',fill);
})();
</script>
	<?php
}, 99 );
