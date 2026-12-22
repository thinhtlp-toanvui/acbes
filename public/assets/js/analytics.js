// Google Analytics setup. The measurement ID comes from Cài đặt website in the admin area.
window.dataLayer = window.dataLayer || [];
function gtag() {
  dataLayer.push(arguments);
}
gtag('js', new Date());
// Visits are counted, but not linked to Google accounts or used for advertising.
gtag('config', document.currentScript.dataset.id, {
  allow_google_signals: false,
  allow_ad_personalization_signals: false,
});
