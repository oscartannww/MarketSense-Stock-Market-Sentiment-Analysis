document.addEventListener('DOMContentLoaded', function() {
  var carousel = document.querySelector('#popularTickerCarousel');
  if (!carousel)return;
  document.querySelectorAll('[data-ticker-scroll]').forEach(function(button) {
    button.addEventListener('click', function() {
      carousel.scrollBy({left:Number(button.dataset.tickerScroll)*Math.max(420, carousel.clientWidth*.72), behavior:'smooth'})
    })
  });
  function update() {
    var max = carousel.scrollWidth-carousel.clientWidth;
    var prev = document.querySelector('[data-ticker-scroll="-1"]'), next = document.querySelector('[data-ticker-scroll="1"]');
    if (prev)prev.disabled = carousel.scrollLeft<4;
    if (next)next.disabled = carousel.scrollLeft>max-4
  }carousel.addEventListener('scroll', update, {passive:true});
  window.addEventListener('resize', update);
  carousel.addEventListener('keydown', function(e) {
    if (e.key === 'ArrowRight') {
      e.preventDefault();
      carousel.scrollBy({left:220, behavior:'smooth'})
    }if (e.key === 'ArrowLeft') {
      e.preventDefault();
      carousel.scrollBy({left:-220, behavior:'smooth'})
    }
  });
  update()
});
