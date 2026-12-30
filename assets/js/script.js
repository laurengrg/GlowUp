// Open and close the mobile menu
const menu = document.querySelector('.menu');
if (menu) menu.addEventListener('click', () => document.querySelector('.links').classList.toggle('open'));
// Click a thumbnail to change the large product image
document.querySelectorAll('.thumbs img').forEach(t =>
  t.addEventListener('click', () => document.getElementById('main-img').src = t.src));
