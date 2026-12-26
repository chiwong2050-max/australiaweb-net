<?php
/* Plugin Name: AW CLS guard (Phase 4, 2026-12-09)
   Purpose: stop the layout shift Lighthouse attributes to the menu bar (nav#site-navigation) and
   the page container (div#page) moving after first paint.

   Why it shifts (audited):
     - zz-catx-menu-label.php printed its .menu-toggle CSS in wp_footer (priority 99), i.e. AFTER the
       browser had already laid out and painted the header. The toggle only got its final
       min-height/min-width/width at the very end, so the header - and everything below it, including
       div#page - grew and jumped.
     - catx-lang-btn.js injects #catx-lang-btn into the header at DOMContentLoaded and adds its own
       stylesheet at that same moment, so the header reflows a second time after load.

   Fix: print the SAME rules as early as possible - in the <head>, at wp_head priority 99 (after the
   theme/GeneratePress CSS, before the footer copies). The header then has its final size from the
   first paint, and the late footer copies / js-injected copies are identical, so nothing moves.

   No rule here is new and nothing is restyled for looks - every declaration is copied from
   zz-catx-menu-label.php and catx-lang-btn.js. The only additions are the mobile min-heights that
   reserve the header/menu-bar space.

   2026-12-10 (state-page CLS): min-height:48px alone was not enough - it is ONE row, so when
   catx-lang-btn.js inserted #catx-lang-btn the block-level .menu-toggle still wrapped onto a SECOND
   row and the bar grew 62 -> 106px (div#page 125 -> 169, CLS 0.368). The mobile media query now also
   makes nav#site-navigation .inside-navigation a flex row (nowrap, align-items:center), sets the
   toggle to inline-flex and pushes it right (margin-left:auto), so the language button (left) and the
   Menu button (right) stay on one row from the first paint. When the menu is open (nav.toggled) the
   row wraps so the menu list keeps its own full-width row. Desktop is unaffected.

   Undo: delete this file. The footer copy in zz-catx-menu-label.php and the js copy in
   catx-lang-btn.js still apply the identical rules, so the site looks the same if this file is
   removed (only the shift comes back). */
if (!defined('ABSPATH')) exit;

add_action('wp_head', function () {
    if (is_admin()) return;
    /* 1. menu-toggle = same rules zz-catx-menu-label.php prints (late) in wp_footer.
       2. #catx-lang-btn = same rules catx-lang-btn.js injects at DOMContentLoaded.
       3. mobile min-heights = reserve the header / menu bar height so a late control cannot grow it.
       Desktop is left untouched (the mobile menu toggle does not exist there). */
    echo '<style id="aw-cls">'
      . '.menu-toggle,.wp-block-navigation__responsive-container-open{min-height:44px;min-width:44px;align-items:center;justify-content:center;gap:6px}'
      . '.catx-ml{font-size:15px;font-weight:600;line-height:1;white-space:nowrap}'
      . '.main-navigation .menu-toggle .mobile-menu{display:none!important}'
      . '.main-navigation .menu-toggle{width:auto!important;max-width:max-content;margin-left:auto}'
      . '#catx-lang-btn{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:4px;min-height:44px;min-width:44px;padding:0 12px;margin:0 6px;border:1.5px solid currentColor;border-radius:999px;font:600 14px/1 system-ui,sans-serif;white-space:nowrap;background:transparent}'
      . '#catx-lang-btn:focus-visible{outline:3px solid #2563eb;outline-offset:2px}'
      . '@media(max-width:768px){'
      .   'nav#site-navigation{display:flow-root}' /* keep the late Google ad's top margin from collapsing through and moving the nav bar down */
      .   '.inside-header,.main-navigation,.main-navigation .inside-navigation{min-height:48px}'
      /* 2026-12-10 (state-page CLS): catx-lang-btn.js inserts #catx-lang-btn immediately BEFORE the
         .menu-toggle. The toggle was display:block, so it wrapped onto a second row: the green bar grew
         from 62px to 106px and div#page moved down 44px (125 -> 169), which is the CLS Lighthouse names
         on body.archive > div#page. A flex row with the toggle inline-flex keeps the language button
         (left) and the Menu button (right, margin-left:auto) on ONE row, before and after the button is
         injected, so the bar never grows. Mobile only - desktop is untouched. */
      .   'nav#site-navigation .inside-navigation{display:flex;align-items:center;flex-wrap:wrap}'
      .   'nav#site-navigation .menu-toggle,nav#site-navigation .wp-block-navigation__responsive-container-open{display:inline-flex}'
      .   'nav#site-navigation .inside-navigation .menu-toggle{margin-left:auto}'
      /* when the menu is open, wrap so the menu list still gets its own full-width row under the bar */
      .   'nav#site-navigation.toggled .inside-navigation{flex-wrap:wrap}'
      .   'nav#site-navigation.toggled .inside-navigation>#primary-menu,nav#site-navigation.toggled .inside-navigation>.main-nav,nav#site-navigation.toggled .inside-navigation>ul.menu{flex:1 1 100%;order:99}'
      /* 2026-12-10 (language button colour): on phones catx-lang-btn.js copies the Menu button colour at
         DOMContentLoaded, while the Menu button is still dark (rgb(15,23,42)), and writes it as an inline
         style. The Menu button turns white later, the language button stays dark on the dark green bar.
         Force the language button in the mobile menu bar to white (colour + border, !important beats the
         inline style). Mobile only; desktop already gets white. */
      .   'nav#site-navigation #catx-lang-btn{color:#fff!important;border-color:#fff!important}'
      /* 2026-12-10 (ad in menu bar): Google Auto ads places div.google-auto-placed inside the mobile menu bar.
         With nowrap it sat beside the language and Menu buttons and squeezed them, and its ins.adsbygoogle has
         an inline margin-left:-100px and z-index:30, so the ad covered both buttons. Now the bar may wrap: the
         buttons stay on row 1 (flex-shrink 0, position relative, z-index above the ad) and any Google ad in the
         bar takes its own full-width row under the buttons (flex-basis 100%, order 100), with the negative left
         offset cancelled. The open menu list has order 99, so it stays right under the buttons and above the ad. Mobile only. */
      .   'nav#site-navigation .inside-navigation>#catx-lang-btn,nav#site-navigation .inside-navigation>.menu-toggle,nav#site-navigation .inside-navigation>.wp-block-navigation__responsive-container-open{flex-shrink:0;position:relative;z-index:40}'
      .   'nav#site-navigation .inside-navigation>.google-auto-placed,nav#site-navigation .inside-navigation>ins.adsbygoogle{flex:0 0 100%!important;width:100%!important;max-width:100%!important;order:100;margin-left:0!important;margin-right:0!important;left:0!important;position:relative}'
      .   'nav#site-navigation .inside-navigation .google-auto-placed ins.adsbygoogle,nav#site-navigation .inside-navigation>ins.adsbygoogle{margin-left:0!important;margin-right:0!important;left:0!important;max-width:100%!important}'
      . '}'
      . '</style>' . "\n";
}, 99);
