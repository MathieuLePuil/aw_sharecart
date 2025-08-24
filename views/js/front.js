/**
* 2025 AltumWeb
*
* NOTICE OF LICENSE
*
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.txt.
* It is also available through the world-wide-web at this URL:
* http://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to license@opensource.org so we can send you a copy immediately.
*
* DISCLAIMER
*
* Do not edit or add to this file if you wish to upgrade PrestaShop to newer
* versions in the future. If you wish to customize PrestaShop for your
* needs please refer to http://www.prestashop.com for more information.
*
*  @author    AltumWeb <contact@mathieulp.fr>
*  @copyright 2025 AltumWeb
*  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
*/

document.addEventListener('DOMContentLoaded', function () {
  var btn = document.getElementById('aw-sharecart-btn');
  var box = document.getElementById('aw-sharecart-result');
  if (!btn || !box || typeof aw_sharecart_create_url === 'undefined') return;

  var input = box.querySelector('.aw-sharecart__input');
  var copyBtn = box.querySelector('.aw-sharecart__copy');

  btn.addEventListener('click', function () {
    btn.disabled = true;
    fetch(aw_sharecart_create_url, {credentials:'same-origin'})
      .then(r => r.json())
      .then(data => {
        if (data.status === 'success') {
          input.value = data.link;
          box.style.display = 'block';
        } else {
          alert('Error: ' + (data.message || 'unknown'));
        }
      })
      .catch(() => alert('Network error'))
      .finally(() => (btn.disabled = false));
  });

  copyBtn.addEventListener('click', function () {
    input.select(); input.setSelectionRange(0, 99999);
    document.execCommand('copy');
    copyBtn.textContent = 'Copied!';
    setTimeout(() => copyBtn.textContent = 'Copy', 1200);
  });
});
