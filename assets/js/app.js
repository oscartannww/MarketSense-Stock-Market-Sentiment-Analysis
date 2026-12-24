// Isolated navbar presentation; anchors retain their original navigation.
document.addEventListener('DOMContentLoaded', () => {
  const bar = document.querySelector('.topbar'), nav = bar?.querySelector('nav');
  if (!bar || !nav || document.querySelector('.auth-switch-page')) return;
  const toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'nav-toggle';
  toggle.textContent = 'Menu';
  nav.id ||= 'primary-navigation';
  toggle.setAttribute('aria-controls', nav.id);
  toggle.setAttribute('aria-expanded', 'false');
  bar.insertBefore(toggle, nav);
  bar.classList.add('nav-enhanced');
  const setOpen = open => {
    bar.classList.toggle('menu-open', open);
    toggle.setAttribute('aria-expanded', String(open));
  };
  toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && bar.classList.contains('menu-open')) {
      setOpen(false);
      toggle.focus();
    }
  });
  document.addEventListener('click', event => {
    if (!bar.contains(event.target)) setOpen(false);
  });
  const group = nav.querySelector('.nav-primary');
  if (group) {
    const links = [...group.querySelectorAll('a')], active = links.filter(link => link.classList.contains('active')).pop();
    const pill = document.createElement('span');
    pill.className = 'nav-highlight';
    pill.setAttribute('aria-hidden', 'true');
    group.prepend(pill);
    group.classList.add('has-highlight');
    const highlight = link => {
      pill.style.opacity = link ? '1' : '0';
      if (!link) return;
      pill.style.width = link.offsetWidth + 'px';
      pill.style.height = link.offsetHeight + 'px';
      pill.style.transform = 'translate(' + link.offsetLeft + 'px,' + link.offsetTop + 'px)';
    };
    links.forEach(link => {
      link.addEventListener('pointerenter', () => highlight(link));
      link.addEventListener('focus', () => highlight(link));
    });
    const restore = () => highlight(links.includes(document.activeElement) ? document.activeElement : active);
    group.addEventListener('pointerleave', restore);
    group.addEventListener('focusout', () => requestAnimationFrame(restore));
    new ResizeObserver(restore).observe(group);
    document.fonts?.ready.then(restore);
    restore();
  }
  let pending = false;
  const syncScroll = () => {
    bar.classList.toggle('is-scrolled', window.scrollY > 16);
    pending = false;
  };
  window.addEventListener('scroll', () => {
    if (!pending) {
      pending = true;
      requestAnimationFrame(syncScroll);
    }
  }, {passive:true});
  syncScroll();
});
document.addEventListener('DOMContentLoaded', () => {
  const dist = document.querySelector('#distributionChart');
  if (dist && window.Chart) new Chart(dist, {type:'doughnut', data:{labels:['Positive', 'Neutral', 'Negative'], datasets:[{data:JSON.parse(dist.dataset.values), backgroundColor:['#16a34a', '#d97706', '#dc2626'], borderColor:'#ffffff', borderWidth:3}]}, options:{maintainAspectRatio:false, plugins:{legend:{position:'bottom', labels:{color:'#64748b', padding:20, usePointStyle:true, pointStyle:'circle'}}}}});
  const trend = document.querySelector('#trendChart');
  if (trend && window.Chart) {
    const rows = JSON.parse(trend.dataset.points);
    new Chart(trend, {type:'line', data:{labels:rows.map(x => x.day), datasets:[{label:'Daily news sentiment', data:rows.map(x => x.score), borderColor:'#9a7d35', backgroundColor:'rgba(197,164,83,.10)', fill:true, tension:.3, pointRadius:2, pointHoverRadius:5, borderWidth:2}]}, options:{maintainAspectRatio:false, interaction:{mode:'index', intersect:false}, scales:{y:{min:-1, max:1, grid:{color:'#e5e7eb'}, ticks:{color:'#64748b'}}, x:{grid:{display:false}, ticks:{color:'#64748b'}}}, plugins:{legend:{display:false}}}})
  }
  const btn = document.querySelector('#analyseBtn'), cancelBtn = document.querySelector('#cancelAnalyseBtn');
  let analysisController = null;
  if (cancelBtn) cancelBtn.addEventListener('click', () => {
    if (analysisController) {
      analysisController.abort();
      analysisController = null
    }cancelBtn.hidden = true;
    btn.disabled = false;
    btn.textContent = 'Retrieve & analyse news';
    const msg = document.querySelector('#jobMessage');
    msg.hidden = false;
    msg.className = 'job-message';
    msg.textContent = 'Analysis cancelled. Articles completed before cancellation may remain saved.'
  });
  if (btn) btn.addEventListener('click', async() => {
    const msg = document.querySelector('#jobMessage');
    analysisController = new AbortController();
    btn.disabled = true;
    cancelBtn.hidden = false;
    btn.textContent = 'Analysing…';
    msg.hidden = false;
    msg.className = 'job-message';
    msg.textContent = 'Retrieving news and running FinBERT. You may cancel this request.';
    try {
      const r = await fetch('api/news.php', {method:'POST', headers:{'Content-Type':'application/json'}, signal:analysisController.signal, body:JSON.stringify({company_id:btn.dataset.company, csrf:document.querySelector('meta[name="csrf"]')?.content || window.csrfToken})});
      const d = await r.json();
      if (!r.ok)throw new Error(d.error || 'Analysis failed');
      analysisController = null;
      cancelBtn.hidden = true;
      msg.classList.add('success');
      msg.textContent = d.message;
      setTimeout(() => location.reload(), 900)
    } catch (e) {
      if (e.name === 'AbortError')return;
      analysisController = null;
      cancelBtn.hidden = true;
      msg.classList.add('error');
      msg.textContent = e.message;
      btn.disabled = false;
      btn.textContent = 'Retrieve & analyse news'
    }
  });
  document.querySelectorAll('[data-favorite-company]').forEach(favoriteBtn => favoriteBtn.addEventListener('click', async() => {
    favoriteBtn.disabled = true;
    try {
      const r = await fetch('api/favorite.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({company_id:favoriteBtn.dataset.favoriteCompany, csrf:document.querySelector('meta[name="csrf"]').content})});
      const d = await r.json();
      if (!r.ok)throw new Error(d.error || 'Could not update favourite');
      favoriteBtn.classList.toggle('active', d.favorite);
      favoriteBtn.textContent = d.favorite?'★':'☆';
      favoriteBtn.title = d.favorite?'Remove from favourites':'Add to favourites';
      favoriteBtn.setAttribute('aria-label', favoriteBtn.title);
      if (!d.favorite && favoriteBtn.closest('#favoriteGrid')) {
        favoriteBtn.closest('[data-company-card]').remove();
        if (!document.querySelector('#favoriteGrid [data-company-card]'))location.reload();
      }
    } catch (e) {
      alert(e.message)
    } finally {
      favoriteBtn.disabled = false
    }
  }));
  const priceCanvas = document.querySelector('#priceChart');
  let priceChart = null;
  const loadPrices = async period => {
    if (!priceCanvas)return;
    const state = document.querySelector('#priceChartState'), value = document.querySelector('#priceValue'), meta = document.querySelector('#priceMeta'), source = document.querySelector('#priceSource');
    state.hidden = false;
    state.textContent = 'Loading historical prices…';
    document.querySelectorAll('[data-price-period]').forEach(x => {
      x.classList.toggle('active', x.dataset.pricePeriod === period);
      x.disabled = true
    });
    try {
      const r = await fetch(`api/prices.php?company_id=${encodeURIComponent(priceCanvas.dataset.company)}&period=${encodeURIComponent(period)}`);
      const d = await r.json();
      if (!r.ok)throw new Error(d.error || 'Price data unavailable');
      if (!d.points.length)throw new Error('No historical prices available for this period.');
      const first = d.points[0].close, last = d.points[d.points.length-1].close, change = last-first, pct = first?change/first*100:0;
      value.textContent = `${d.currency} ${Number(last).toFixed(2)}`;
      value.className = change >= 0?'price-up':'price-down';
      meta.textContent = `${change>=0?'+':''}${change.toFixed(2)} (${change>=0?'+':''}${pct.toFixed(2)}%)`;
      meta.className = change >= 0?'price-up':'price-down';
      source.textContent = `Source: ${d.source} · ${d.symbol} · ${d.exchange}`;
      if (priceChart)priceChart.destroy();
      const up = change >= 0;
      priceChart = new Chart(priceCanvas, {type:'line', data:{labels:d.points.map(x => x.date), datasets:[{data:d.points.map(x => x.close), borderColor:up?'#16a34a':'#dc2626', backgroundColor:up?'rgba(22,163,74,.08)':'rgba(220,38,38,.08)', fill:true, tension:.15, pointRadius:0, borderWidth:2}]}, options:{maintainAspectRatio:false, interaction:{intersect:false, mode:'index'}, plugins:{legend:{display:false}, tooltip:{callbacks:{label:c => `${d.currency} ${Number(c.raw).toFixed(2)}`}}}, scales:{x:{grid:{display:false}, ticks:{color:'#64748b', maxTicksLimit:7, maxRotation:0}}, y:{position:'right', grid:{color:'#e5e7eb'}, ticks:{color:'#64748b', callback:v => Number(v).toFixed(0)}}}}});
      state.hidden = true
    } catch (e) {
      state.hidden = false;
      state.textContent = e.message;
      value.textContent = 'Unavailable';
      meta.textContent = '';
      source.textContent = ''
    } finally {
      document.querySelectorAll('[data-price-period]').forEach(x => x.disabled = false)
    }
  };
  document.querySelectorAll('[data-price-period]').forEach(x => x.addEventListener('click', () => loadPrices(x.dataset.pricePeriod)));
  const priceModal = document.querySelector('#priceModal'), openPrice = document.querySelector('#openPriceChart');
  let pricesLoaded = false;
  const closePriceModal = () => {
    if (!priceModal)return;
    priceModal.hidden = true;
    document.body.classList.remove('modal-open');
    openPrice?.focus()
  };
  openPrice?.addEventListener('click', () => {
    priceModal.hidden = false;
    document.body.classList.add('modal-open');
    priceModal.querySelector('.modal-close')?.focus();
    if (!pricesLoaded) {
      pricesLoaded = true;
      loadPrices('1m')
    } else setTimeout(() => priceChart?.resize(), 50)
  });
  document.querySelectorAll('[data-close-price-modal]').forEach(x => x.addEventListener('click', closePriceModal));
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && priceModal && !priceModal.hidden)closePriceModal()
  });
  const newsKeyword = document.querySelector('#newsKeyword'), clearNewsSearch = document.querySelector('#clearNewsSearch'), newsRows = [...document.querySelectorAll('[data-news-row]')], newsCount = document.querySelector('#newsMatchCount'), newsEmpty = document.querySelector('#newsSearchEmpty'), newsWrap = document.querySelector('#newsTableWrap'), sentimentFilter = document.querySelector('#newsSentiment'), topicFilter = document.querySelector('#newsTopic'), relevanceFilter = document.querySelector('#newsRelevance'), resetFilters = document.querySelector('#resetNewsFilters');
  const filterNews = () => {
    const terms = (newsKeyword?.value || '').toLocaleLowerCase().trim().split(/\s+/).filter(Boolean);
    let matches = 0;
    newsRows.forEach(row => {
      const show = terms.every(term => row.dataset.search.includes(term)) && (!sentimentFilter?.value || row.dataset.sentiment === sentimentFilter.value) && (!topicFilter?.value || row.dataset.topic === topicFilter.value) && (!relevanceFilter?.value || row.dataset.relevance === relevanceFilter.value);
      row.hidden = !show;
      if (show)matches++
    });
    if (newsCount)newsCount.textContent = matches;
    if (clearNewsSearch)clearNewsSearch.hidden = !terms.length;
    if (newsEmpty)newsEmpty.hidden = matches>0;
    if (newsWrap)newsWrap.hidden = matches === 0
  };
  newsKeyword?.addEventListener('input', filterNews);
  [sentimentFilter, topicFilter, relevanceFilter].forEach(x => x?.addEventListener('change', filterNews));
  clearNewsSearch?.addEventListener('click', () => {
    newsKeyword.value = '';
    filterNews();
    newsKeyword.focus()
  });
  resetFilters?.addEventListener('click', () => {
    newsKeyword.value = '';
    sentimentFilter.value = '';
    topicFilter.value = '';
    relevanceFilter.value = '';
    filterNews()
  });
  document.querySelectorAll('.topbar .nav-link').forEach(link => {
    const match = link.textContent.trim().match(/^Alerts\s*\((\d+)\)$/);
    if (match)link.innerHTML = `Alerts <span class="notification-badge">${match[1]}</span>`
  });
  document.querySelectorAll('.evaluation-item').forEach(() => {});
  document.querySelectorAll('.admin-grid table tbody tr td:last-child').forEach(cell => {
    if (cell.textContent.trim() === '✓')cell.classList.add('evaluation-correct');
    if (cell.textContent.trim() === '✕')cell.classList.add('evaluation-wrong')
  });
});
