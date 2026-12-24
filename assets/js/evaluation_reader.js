document.addEventListener('DOMContentLoaded', function() {
  var buttons = document.querySelectorAll('.evaluation-read');
  if (!buttons.length)return;
  var modal = document.createElement('div');
  modal.className = 'article-reader';
  modal.hidden = true;
  modal.innerHTML = '<div class="article-reader-backdrop" data-close-reader></div><section class="panel article-reader-dialog" role="dialog" aria-modal="true" aria-labelledby="readerTitle"><button class="modal-close" type="button" data-close-reader aria-label="Close article">×</button><span class="eyebrow" id="readerMeta">ARTICLE REVIEW</span><h2 id="readerTitle">Loading article…</h2><p class="article-reader-source" id="readerSource"></p><div class="article-reader-body" id="readerBody"></div><div class="article-reader-actions"><button class="button ghost" type="button" data-close-reader>Close</button><a class="button" id="readerLink" href="#" target="_blank" rel="noopener noreferrer">Open full article ↗</a></div></section>';
  document.body.appendChild(modal);
  var title = modal.querySelector('#readerTitle'), source = modal.querySelector('#readerSource'), body = modal.querySelector('#readerBody'), link = modal.querySelector('#readerLink'), last = null;
  function close() {
    modal.hidden = true;
    document.body.classList.remove('modal-open');
    last?.focus()
  }
  modal.querySelectorAll('[data-close-reader]').forEach(function(x) {
    x.addEventListener('click', close)
  });
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !modal.hidden)close()
  });
  buttons.forEach(function(button) {
    button.addEventListener('click', async function() {
      last = button;
      modal.hidden = false;
      document.body.classList.add('modal-open');
      title.textContent = 'Loading article…';
      source.textContent = '';
      body.innerHTML = '<p class="muted">Loading the article details…</p>';
      link.hidden = true;
      try {
        var r = await fetch('api/evaluation_article.php?news_id='+button.dataset.newsId), d = await r.json();
        if (!r.ok)throw new Error(d.error || 'Could not load article');
        var a = d.article;
        title.textContent = a.title;
        source.textContent = a.source+' · '+a.company_name+' ('+a.ticker_symbol+') · '+new Date(a.published_at.replace(' ', 'T')).toLocaleString();
        body.innerHTML = '';
        var p = document.createElement('p');
        p.textContent = a.description || 'No summary was supplied by the news provider. Use the full article link below to read the original story before labelling it.';
        body.appendChild(p);
        link.href = a.article_url;
        link.hidden = false
      } catch (e) {
        title.textContent = 'Article unavailable';
        body.textContent = e.message
      }
    })
  });
});
