<style>
/* Farmacia19 – presentazione del percorso di acquisto, isolata dalle altre pagine. */
.f19-purchase {
    --f19-ink: #14324a; --f19-muted: #526476; --f19-line: #dce5e9;
    --f19-accent: #00877e; --f19-accent-dark: #006c66; --f19-soft: #edf9f7;
    background: #f7fafb; color: var(--f19-ink);
}
.f19-purchase .shop-cart, .f19-purchase .shop-checkout {padding: 30px 0 56px !important;}
.f19-purchase .shop-cart > .container, .f19-purchase .shop-checkout > .container {max-width: 1320px;}
.f19-purchase-progress {margin: 0 auto 28px; max-width: 730px;}
.f19-purchase-progress ol {display:flex; align-items:center; list-style:none; margin:0; padding:0; gap:0;}
.f19-purchase-progress li {display:flex; align-items:center; flex:1 1 0; min-width:0; gap:12px; font-size:14px; font-weight:650; color:var(--f19-muted);}
.f19-purchase-progress li:last-child {flex:0 0 auto;}
.f19-purchase-progress li:not(:last-child)::after {content:""; height:2px; background:var(--f19-line); flex:1; margin-right:12px; min-width:8px;}
.f19-purchase-progress a, .f19-step-label {display:flex; align-items:center; gap:8px; color:inherit; white-space:nowrap;}
.f19-step-dot {width:32px; height:32px; border:1px solid var(--f19-line); background:white; display:grid; place-items:center; border-radius:50%; font-size:13px; font-weight:700; flex:none;}
.f19-purchase-progress [aria-current="step"] {color:var(--f19-accent-dark);}
.f19-purchase-progress [aria-current="step"] .f19-step-dot {color:white; background:var(--f19-accent); border-color:var(--f19-accent);}
.f19-progress-shipping .f19-progress-cart .f19-step-dot, .f19-progress-payment .f19-progress-cart .f19-step-dot, .f19-progress-payment .f19-progress-shipping .f19-step-dot {color:#fff;background:#238348;border-color:#238348;}
.f19-progress-shipping .f19-progress-cart::after, .f19-progress-payment .f19-progress-cart::after, .f19-progress-payment .f19-progress-shipping::after {background:#9cd5c7;}
.f19-purchase-heading {display:flex; justify-content:space-between; align-items:center; gap:12px; margin:0 0 24px;}
.f19-purchase-heading h1 {font-size:clamp(25px,3vw,36px); font-weight:750; line-height:1.2; margin:0; color:var(--f19-ink); letter-spacing:-.7px;}
.f19-purchase-heading > a {font-size:14px; font-weight:650; color:var(--f19-accent-dark); display:inline-flex; align-items:center; gap:8px;}
.f19-purchase .shop-cart-wrap > .row, .f19-purchase #payForm > .row {--bs-gutter-x:24px; --bs-gutter-y:20px; align-items:flex-start;}
.f19-purchase .shop-cart-wrap > .row > div, .f19-purchase #payForm > .row > div {min-width:0;}
.f19-purchase .cart-table, .f19-purchase .shop-cart-summary, .f19-purchase .shop-checkout-step .accordion-item {
    background:#fff; border:1px solid var(--f19-line); border-radius:14px;
    box-shadow:0 2px 8px rgba(20,50,74,.035); margin:0;
}
.f19-purchase .shop-cart-summary {padding:22px; min-width:0;}
.f19-purchase .shop-cart-summary h5 {color:var(--f19-ink); font-size:21px; font-weight:750; margin:0 0 18px; letter-spacing:-.3px;}
.f19-purchase .shop-cart-summary ul {list-style:none;padding:0;margin:0;}
.f19-purchase .shop-cart-summary li {display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin:0 0 11px; font-size:14px; color:var(--f19-ink);}
.f19-purchase .shop-cart-summary li.hidden {display:none!important;}
.f19-purchase .shop-cart-summary li strong {font-weight:550; color:var(--f19-muted);}
.f19-purchase .shop-cart-summary li span {float:none; text-align:right; font-weight:650; white-space:nowrap;}
.f19-purchase .shop-cart-summary .shop-cart-total {border-top:1px solid var(--f19-line); padding-top:16px; margin:16px 0 0; font-size:21px;}
.f19-purchase .shop-cart-summary .shop-cart-total strong {font-weight:750; color:var(--f19-ink);}
.f19-purchase .shop-cart-summary .shop-cart-total span {font-weight:800; color:var(--f19-ink);}
.f19-purchase .shop-cart-summary > .text-end {margin-top:20px!important;}
.f19-purchase .shop-cart-summary > .text-end > .theme-btn, .f19-purchase .f19-empty-action {
    width:100%; min-height:51px; display:flex; align-items:center; justify-content:center; gap:10px;
    background:var(--f19-accent-dark)!important; color:white!important; border:1px solid var(--f19-accent-dark);
    border-radius:10px; text-transform:none; font-size:16px; font-weight:700; padding:12px 14px; box-shadow:none;
}
.f19-purchase .shop-cart-summary > .text-end > .theme-btn:hover, .f19-purchase .f19-empty-action:hover {background:#00574f!important;}
.f19-purchase .shop-cart-summary > .text-end > .theme-btn::before, .f19-purchase .shop-cart-summary > .text-end > .theme-btn::after {display:none!important;}
.f19-purchase .shop-cart-summary > .text-end > .theme-btn i {margin:0;}
.f19-secure-note {color:var(--f19-muted); text-align:center; font-size:12px; margin:12px 0 0;}
.f19-secure-note i {color:#228348; margin-right:4px;}
.f19-shipping-progress {background:#eff8f1; border:1px solid #d5ebd9; color:#21693a; border-radius:10px; padding:12px 13px; margin:0 0 17px; font-size:13px; line-height:1.45;}
.f19-shipping-progress > div:first-child {display:flex; gap:9px; align-items:flex-start; font-weight:550;}
.f19-shipping-progress i {font-size:17px;margin-top:2px;}
.f19-shipping-track {height:6px; border-radius:6px; background:#d8e9dc; margin-top:10px; overflow:hidden;}
.f19-shipping-track > span {display:block; height:100%; border-radius:6px; background:#27884b;}
.f19-purchase .f19-coupon {margin:0 0 20px; padding:0; }
.f19-purchase .f19-coupon label {display:block; font-size:13px; font-weight:650; margin-bottom:6px;}
.f19-purchase .f19-coupon .form-group {display:flex; gap:8px; margin:0;}
.f19-purchase .f19-coupon .form-control {height:44px; min-width:0; padding:9px 10px; border:1px solid var(--f19-line); border-radius:8px; font-size:14px;}
.f19-purchase .f19-coupon .theme-btn {position:static; flex:none; padding:8px 14px; color:white!important; background:var(--f19-accent-dark)!important; border-radius:8px; font-size:13px; text-transform:none;}
.f19-purchase .removeCoupon {background:#fff!important; border:1px solid var(--f19-line)!important; color:var(--f19-accent-dark)!important; font-size:13px; border-radius:8px; text-transform:none; padding:8px 12px;}
.f19-purchase .removeCoupon:hover {background:var(--f19-soft)!important; color:var(--f19-accent-dark)!important;}
.f19-purchase .removeCoupon::before, .f19-purchase .removeCoupon::after, .f19-purchase .f19-coupon .theme-btn::before, .f19-purchase .f19-coupon .theme-btn::after {display:none!important;}
.f19-coupon-link {display:flex; align-items:center; gap:8px; border:1px solid var(--f19-line); border-radius:9px; color:var(--f19-accent-dark); font-size:13px; font-weight:600; padding:11px 12px; margin:0 0 18px;}
.f19-coupon-link i:last-child {margin-left:auto;}
.f19-order-products {margin:0 0 16px;}
.f19-order-product {display:grid; grid-template-columns:52px minmax(0,1fr) auto; gap:11px; align-items:center; padding:12px 0; border-bottom:1px solid #edf1f3;}
.f19-order-product:first-child {padding-top:0;}
.f19-order-image {width:52px; height:64px; display:block; position:relative; overflow:hidden; min-width:0; min-height:0; box-sizing:border-box;}
/* Keep portrait/landscape packshots inside a fixed thumbnail, even with theme-wide image rules. */
.f19-purchase .shop-cart-summary .f19-order-image img {
    position:absolute!important; inset:0!important; display:block!important;
    width:100%!important; height:100%!important; max-width:100%!important; max-height:100%!important;
    min-width:0!important; min-height:0!important; margin:0!important; padding:0!important;
    object-fit:contain!important; object-position:center!important; box-sizing:border-box;
}
.f19-order-info {display:flex; flex-direction:column; gap:4px; min-width:0;}
.f19-order-info a {font-size:13px; font-weight:650; line-height:1.4; color:var(--f19-ink); overflow-wrap:anywhere;}
.f19-order-info small {color:var(--f19-muted); font-size:12px;}
.f19-order-price {color:var(--f19-ink); font-size:14px; white-space:nowrap;}
/* Carrello: tabella compatta su desktop, card native già presenti su mobile. */
.f19-purchase .shop-cart-wrap > .row > .col-lg-8:has(.cart-table):not(:has(#table-cart-wrapper, .cart-item)) {display:none;}
.f19-purchase .cart-table {overflow:hidden; padding:0 12px;}
.f19-purchase #table-cart-wrapper {margin:0;}
.f19-purchase #table-cart-wrapper thead tr {background:#fff;color:var(--f19-muted);}
.f19-purchase #table-cart-wrapper thead th {font-size:11px; padding:14px 7px; color:var(--f19-muted); border-bottom:1px solid var(--f19-line); letter-spacing:0;}
.f19-purchase #table-cart-wrapper tbody td {padding:13px 7px; font-size:14px; border-color:#edf1f3;}
.f19-purchase #table-cart-wrapper tbody tr:last-child td {border-bottom:0;}
.f19-purchase .shop-cart-img {width:70px;height:76px;}
.f19-purchase .shop-cart-img img {padding:0;}
.f19-purchase .shop-cart-name {font-size:14px; line-height:1.5; overflow-wrap:anywhere;}
.f19-purchase .shop-cart-name a {color:var(--f19-ink);}
.f19-purchase .shop-cart-price, .f19-purchase .shop-cart-subtotal {white-space:nowrap;}
.f19-purchase .shop-cart-qty {display:inline-flex; align-items:center; gap:2px; width:auto; border:1px solid var(--f19-line); border-radius:8px; padding:3px; flex-wrap:nowrap;}
.f19-purchase .shop-cart-qty button {flex:0 0 30px; width:30px; height:34px; background:var(--f19-soft); color:var(--f19-accent-dark); border-radius:6px; line-height:1; display:inline-grid; place-items:center;}
.f19-purchase .shop-cart-qty button:hover:not(:disabled) {background:var(--f19-accent-dark);color:#fff;}
.f19-purchase .shop-cart-qty button:disabled {opacity:.45;cursor:not-allowed;}
.f19-purchase .shop-cart-qty input.quantity {width:34px; padding:0; font-weight:700; color:var(--f19-ink); user-select:none; pointer-events:none;}
.f19-purchase .shop-cart-remove {width:32px;height:32px;line-height:30px;color:var(--f19-muted);border-radius:8px;}
.f19-purchase .shop-cart-remove:hover {color:#b42318;border-color:#b42318;}
.f19-purchase .cart-item {margin:0; padding:15px 0; border:0; border-radius:0; border-bottom:1px solid #edf1f3; gap:12px; align-items:center;}
.f19-purchase .cart-item:last-child {border-bottom:0;}
.f19-purchase .cart-item-img {flex:0 0 68px; width:68px;}
.f19-purchase .cart-item img {width:68px;height:80px;margin:0;}
.f19-purchase .cart-item-details {min-width:0;}
.f19-purchase .cart-item-details h5 {font-size:14px;line-height:1.4;overflow-wrap:anywhere;}
.f19-purchase .cart-item-details .subtotal {margin:5px 0 8px;color:var(--f19-ink);}
.f19-purchase .cart-item-qty {border:0; padding:0; flex-wrap:wrap; gap:4px;}
.f19-purchase .cart-item-qty .cart-remove {margin-left:5px;color:#a52a23;background:#fff;border:1px solid #eadbd9;border-radius:6px;font-size:12px;}
.f19-purchase .shop-cart-summary.text-center {padding:46px 20px;}
.f19-purchase .shop-cart-summary.text-center > i {font-size:56px!important;}
.f19-purchase .f19-empty-action {max-width:240px;margin:20px auto 0;}
/* Checkout: preserve Bootstrap collapses and payment hooks, restyle only. */
.f19-purchase .shop-checkout-step .accordion {display:flex; flex-direction:column; gap:14px;}
.f19-purchase .shop-checkout-step .accordion-item {overflow:visible;}
.f19-purchase .shop-checkout-step .accordion-button {padding:17px 20px; gap:10px; color:var(--f19-ink); font-size:17px; font-weight:750; box-shadow:none; border-radius:14px; line-height:1.4;}
.f19-purchase .shop-checkout-step .accordion-button:not(.collapsed) {color:var(--f19-ink); background:#fff;}
.f19-heading-icon {color:var(--f19-accent-dark); font-size:17px; flex:none;}
.f19-purchase .shop-checkout-step .accordion-body {border-top:1px solid #edf1f3; padding:18px 20px;}
.f19-purchase #checkoutStep2 .shop-checkout-form {margin:0;}
.f19-purchase #checkoutStep2 .f19-shipping-section {padding:0!important;}
.f19-purchase #checkoutStep2 .f19-address-list {gap:10px;}
.f19-purchase #checkoutStep2 .f19-address-card {border-radius:10px; padding:15px; gap:12px; flex-wrap:wrap;}
.f19-purchase #checkoutStep2 .f19-address-details {gap:12px;}
.f19-purchase #checkoutStep2 .f19-address-icon {flex:0 0 34px;width:34px;height:44px;border:0;font-size:23px;}
.f19-purchase #checkoutStep2 .f19-address-content {gap:5px;}
.f19-purchase #checkoutStep2 .f19-address-name {font-size:16px;}
.f19-purchase #checkoutStep2 .f19-address-line {font-size:14px; gap:7px; overflow-wrap:anywhere;}
.f19-purchase #checkoutStep2 .f19-address-note {overflow-wrap:anywhere;}
.f19-purchase #checkoutStep2 .f19-edit-address {font-size:12px; padding:8px 10px; border-radius:8px;}
.f19-purchase #checkoutStep2 .f19-add-address-wrapper {margin-top:12px;}
.f19-purchase #checkoutStep2 .f19-add-address {min-height:43px; font-size:13px; max-width:240px;}
.f19-purchase #checkoutStep3 .accordion-body {padding:17px 20px;}
/* Righe di pagamento: griglia identica per tutte, senza indicatori circolari. */
.f19-purchase #checkoutStep3 .payment {
    display:grid!important;grid-template-columns:minmax(0,1fr);grid-auto-rows:1fr;
    align-items:stretch;gap:4px!important;margin:0 0 10px!important;
}
.f19-purchase #checkoutStep3 .payment > li {
    width:100%!important;min-width:0;margin:0!important;padding:0!important;box-sizing:border-box;
}
.f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link {
    --f19-logo-col:90px;
    position:relative;display:grid!important;grid-template-columns:minmax(0,1fr) var(--f19-logo-col);
    align-items:center!important;justify-items:stretch;align-self:stretch;
    width:100%!important;height:100%!important;min-height:56px!important;box-sizing:border-box;
    margin:0!important;padding:7px 13px!important;gap:10px!important;
    text-align:left!important;border-radius:10px!important;font-size:15px!important;box-shadow:none!important;
}
.f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link > span {
    grid-column:1;grid-row:1;display:block!important;justify-self:start;align-self:center;min-width:0;
    margin:0!important;padding:0!important;text-align:left!important;line-height:1.35;overflow-wrap:anywhere;
}
.f19-purchase #checkoutStep3 .payment > li[data-id] > .nav-link.active {
    background:#eff8f6!important;border-color:var(--f19-accent)!important;box-shadow:0 0 0 1px var(--f19-accent)!important;
}
.f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link::before,
.f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link::after {content:none!important;display:none!important;}
/* I PNG originali hanno proporzioni e margini trasparenti diversi:
   dimensioniamo la parte visibile, senza deformare né sostituire i loghi. */
.f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link > .checkout-card-img,
.f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link > .checkout-payment-img {
    grid-column:2;grid-row:1;order:0;position:relative;display:flex!important;
    align-items:center;justify-content:center;justify-self:end;
    width:var(--f19-logo-col)!important;height:36px!important;min-width:0!important;
    border:0!important;padding:0!important;margin:0!important;overflow:visible!important;
}
.f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link > :is(.checkout-card-img,.checkout-payment-img) > img {
    display:block!important;position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
    width:var(--f19-logo-w,76px)!important;height:var(--f19-logo-h,36px)!important;
    max-width:none!important;max-height:none!important;margin:0!important;padding:0!important;
    object-fit:contain;pointer-events:none;
}
.f19-purchase #checkoutStep3 .f19-pay-logo-cards {--f19-logo-w:82px;--f19-logo-h:82px;}
.f19-purchase #checkoutStep3 .f19-pay-logo-apple {--f19-logo-w:69px;--f19-logo-h:69px;}
.f19-purchase #checkoutStep3 .f19-pay-logo-google {--f19-logo-w:88px;--f19-logo-h:48px;}
.f19-purchase #checkoutStep3 .f19-pay-logo-paypal {--f19-logo-w:82px;--f19-logo-h:26px;}
/* Icone generiche in antracite neutro, coordinate ai marchi di pagamento. */
.f19-purchase #checkoutStep3 .f19-pay-generic-icon {
    color:#263241!important;font-size:28px;line-height:1;
    display:inline-flex;align-items:center;justify-content:center;gap:4px;
}
.f19-purchase #checkoutStep3 .f19-pay-generic-icon .fa-coins {font-size:19px;color:inherit!important;}
.f19-purchase #checkoutStep3 .f19-bank-notice {
    display:flex;align-items:flex-start;gap:12px;padding:13px 15px;
    margin:10px 0 0;background:#f0f7fc;border:1px solid #d6e5f1;
    border-radius:10px;color:var(--f19-ink);text-align:left;
}
.f19-purchase #checkoutStep3 .f19-bank-notice-icon {
    flex:0 0 32px;width:32px;height:32px;border-radius:8px;
    display:grid;place-items:center;background:#e1edf6;color:#316b91;font-size:17px;
}
.f19-purchase #checkoutStep3 .f19-bank-notice-content {min-width:0;}
.f19-purchase #checkoutStep3 .f19-bank-notice-content strong {
    display:block;color:#244b69;font-size:14px;line-height:1.4;margin-bottom:3px;font-weight:700;
}
.f19-purchase #checkoutStep3 .f19-bank-notice-content p {
    color:#456177;font-size:13px;line-height:1.5;margin:0;
}
/* PayPal mantiene l'overlay del SDK senza incidere sulle dimensioni della riga. */
.f19-purchase #paypalButtons {
    position:absolute!important;inset:0!important;width:100%!important;height:100%!important;
    z-index:1;margin:0!important;padding:0!important;opacity:0!important;
}
.f19-purchase #checkoutStep3 .f19-cards-section {max-width:100%; min-width:0;}
.f19-purchase .theme-btn:focus-visible, .f19-purchase a:focus-visible, .f19-purchase button:focus-visible {outline:3px solid #64c6bc;outline-offset:3px;}
@media (min-width:1200px) {
    .f19-purchase .shop-cart-wrap > .row > .col-lg-4, .f19-purchase #payForm > .row > .col-lg-4 {width:38%;}
    .f19-purchase .shop-cart-wrap > .row > .col-lg-8, .f19-purchase #payForm > .row > .col-lg-8 {width:62%;}
}
@media (min-width:992px) {
    .f19-purchase .shop-cart-wrap > .row > .col-lg-4, .f19-purchase #payForm > .row > .col-lg-4 {position:sticky;top:150px;}
}
@media (max-width:1199px) {
    .f19-purchase #table-cart-wrapper {display:none!important;}
    .f19-purchase .cart-mobile {display:block!important;}
    .f19-purchase .cart-table > .table-responsive {display:none!important;}
}
@media (max-width:991px) {
    .f19-purchase .shop-cart-summary {margin-top:0;}
    .f19-purchase .shop-cart-wrap > .row, .f19-purchase #payForm > .row {--bs-gutter-y:16px;}
}
@media (max-width:575px) {
    .f19-purchase .shop-cart, .f19-purchase .shop-checkout {padding:22px 0 34px!important;}
    .f19-purchase-progress {margin-bottom:20px;}
    .f19-purchase-progress li {gap:5px;font-size:11px;}
    .f19-purchase-progress li:not(:last-child)::after {margin-right:5px;min-width:5px;}
    .f19-purchase-progress a,.f19-step-label {gap:4px;}
    .f19-step-dot {width:24px;height:24px;font-size:11px;}
    .f19-purchase-heading {align-items:flex-start;flex-direction:column;gap:8px;margin-bottom:16px;}
    .f19-purchase-heading > a {font-size:13px;}
    .f19-purchase .shop-cart-summary {padding:16px;}
    .f19-purchase .shop-cart-summary h5 {font-size:19px;}
    .f19-purchase .shop-cart-summary .shop-cart-total {font-size:19px;}
    .f19-purchase .shop-checkout-step .accordion-button {font-size:15px;padding:14px 13px;}
    .f19-purchase .shop-checkout-step .accordion-body,.f19-purchase #checkoutStep3 .accordion-body {padding:12px;}
    .f19-purchase #checkoutStep2 .f19-address-card {padding:12px;gap:9px;}
    .f19-purchase #checkoutStep2 .f19-address-details {gap:7px;}
    .f19-purchase #checkoutStep2 .f19-address-icon {width:25px;flex-basis:25px;}
    .f19-purchase #checkoutStep3 .payment > li.nav-item > .nav-link {
        --f19-logo-col:76px;min-height:54px!important;padding:6px 10px!important;gap:8px!important;font-size:14px!important;
    }
    .f19-purchase #checkoutStep3 .f19-pay-logo-cards {--f19-logo-w:73px;--f19-logo-h:73px;}
    .f19-purchase #checkoutStep3 .f19-pay-logo-apple {--f19-logo-w:62px;--f19-logo-h:62px;}
    .f19-purchase #checkoutStep3 .f19-pay-logo-google {--f19-logo-w:76px;--f19-logo-h:42px;}
    .f19-purchase #checkoutStep3 .f19-pay-logo-paypal {--f19-logo-w:73px;--f19-logo-h:23px;}
    .f19-purchase #checkoutStep3 .f19-pay-generic-icon {font-size:25px;}
    .f19-purchase #checkoutStep3 .f19-pay-generic-icon .fa-coins {font-size:17px;}
    .f19-purchase #checkoutStep3 .f19-bank-notice {padding:10px;gap:9px;}
    .f19-order-product {grid-template-columns:46px minmax(0,1fr) auto;gap:8px;}
    .f19-order-image {width:46px;height:58px;}
    .f19-order-price {font-size:13px;}
}
</style>
