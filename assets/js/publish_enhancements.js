document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.role-form').forEach(form => {
    const select = form.querySelector('select'), button = form.querySelector('button');
    if (!select || !button)return;
    button.textContent = 'Save role';
    button.disabled = true;
    const initial = select.value;
    select.addEventListener('change', () => {
      button.disabled = select.value === initial
    })
  });
  const homeTrust = document.querySelector('.home-hero .trust-row');
  if (homeTrust) {
    fetch('api/site_status.php').then(r => r.json()).then(d => {
      const s = document.createElement('span');
      s.className = 'market-update';
      s.textContent = d.last_market_update?`Last news update: ${new Date(d.last_market_update.replace(' ','T')).toLocaleString()}`:'No market news has been analysed yet';
      homeTrust.after(s)
    }).catch (() => {})
  }const searchInput = document.querySelector('#companySearch');
  if (searchInput) {
    const form = searchInput.closest('form'), current = new URLSearchParams(location.search).get('q')?.trim();
    let recent = JSON.parse(localStorage.getItem('marketsenseRecentSearches') || '[]');
    if (current) {
      recent = [current, ...recent.filter(x => x.toLowerCase() !== current.toLowerCase())].slice(0, 5);
      localStorage.setItem('marketsenseRecentSearches', JSON.stringify(recent))
    }if (recent.length) {
      const box = document.createElement('div');
      box.className = 'recent-searches';
      box.innerHTML = '<span>Recent searches</span>'+recent.map(q => `<a href="search.php?q=${encodeURIComponent(q)}">${esc(q)}</a>`).join('');
      form.after(box)
    }
  }
  const comparison = document.querySelector('#comparisonDistribution');
  if (comparison) {
    let attempts = 0;
    const render = () => {
      const state = document.querySelector('#comparisonChartState');
      if (!window.Chart) {
        if (attempts++<30) {
          setTimeout(render, 100);
          return
        }if (state)state.textContent = 'The chart library could not load. Refresh the page and try again.';
        return
      }try {
        const rows = JSON.parse(comparison.dataset.companies), totals = rows.map(x => x.positive+x.neutral+x.negative), pct = (v, i) => totals[i]?v/totals[i]*100:0;
        new Chart(comparison, {type:'bar', data:{labels:rows.map((x, i) => `${x.ticker} — ${totals[i]} article${totals[i]===1?'':'s'}`), datasets:[{label:'Positive', data:rows.map((x, i) => pct(x.positive, i)), counts:rows.map(x => x.positive), backgroundColor:'#16a34a'}, {label:'Neutral', data:rows.map((x, i) => pct(x.neutral, i)), counts:rows.map(x => x.neutral), backgroundColor:'#d97706'}, {label:'Negative', data:rows.map((x, i) => pct(x.negative, i)), counts:rows.map(x => x.negative), backgroundColor:'#dc2626'}]}, options:{indexAxis:'y', maintainAspectRatio:false, responsive:true, scales:{x:{stacked:true, min:0, max:100, ticks:{color:'#64748b', callback:v => v+'%'}, grid:{color:'#e5e7eb'}}, y:{stacked:true, ticks:{color:'#374151', font:{weight:'700'}}, grid:{display:false}}}, plugins:{legend:{position:'bottom', labels:{color:'#374151', padding:18, usePointStyle:true}}, tooltip:{callbacks:{label:c => `${c.dataset.label}: ${c.raw.toFixed(1)}% (${c.dataset.counts[c.dataIndex]} articles)`}}}}});
        if (state)state.hidden = true
      } catch (_) {
        if (state)state.textContent = 'The comparison graph could not be displayed.'
      }
    };
    render()
  }
  document.querySelectorAll('input[type="password"]').forEach(input => {
    const wrap = document.createElement('span');
    wrap.className = 'password-field';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'password-toggle';
    toggle.textContent = 'Show';
    toggle.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show?'text':'password';
      toggle.textContent = show?'Hide':'Show'
    });
    wrap.appendChild(toggle);
  });
  const p = document.querySelector('form input[name="password"][autocomplete="new-password"]');
  if (p && document.querySelector('input[name="confirm_password"]')) {
    const meter = document.createElement('div');
    meter.className = 'password-strength';
    meter.innerHTML = '<i></i><span>Use 8+ characters with letters, numbers and symbols.</span>';
    p.closest('.password-field').after(meter);
    p.addEventListener('input', () => {
      const v = p.value;
      let s = Number(v.length >= 8)+Number(/[a-z]/i.test(v))+Number(/\d/.test(v))+Number(/[^\w]/.test(v));
      meter.dataset.score = s;
      meter.querySelector('span').textContent = v?['Too short', 'Weak', 'Fair', 'Good', 'Strong'][s]:'Use 8+ characters with letters, numbers and symbols.'
    })
  }
  const links = ['dashboard.php', 'search.php', 'compare.php', 'favorites.php', 'search.php', 'evaluation.php'];
  document.querySelectorAll('.home-capabilities article').forEach((c, i) => {
    c.tabIndex = 0;
    c.setAttribute('role', 'link');
    c.addEventListener('click', () => location.href = links[i]);
    c.addEventListener('keydown', e => {
      if (e.key === 'Enter')c.click()
    })
  });
  const input = document.querySelector('#companySearch');
  if (input) {
    const form = input.closest('form'), list = document.createElement('div');
    list.className = 'autocomplete-list';
    list.hidden = true;
    form.appendChild(list);
    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length<2) {
        list.hidden = true;
        return
      }timer = setTimeout(async() => {
        try {
          const r = await fetch(`api/companies.php?q=${encodeURIComponent(q)}`), d = await r.json();
          list.innerHTML = '';
          d.companies.slice(0, 8).forEach(c => {
            const a = document.createElement('a');
            a.href = c.company_id?`dashboard.php?company_id=${c.company_id}`:`search.php?q=${encodeURIComponent(c.ticker_symbol)}`;
            a.innerHTML = `<b>${esc(c.ticker_symbol)}</b><span>${esc(c.company_name)}</span><small>${esc(c.exchange)}</small>`;
            list.appendChild(a)
          });
          list.hidden = !list.children.length
        } catch (_) {
          list.hidden = true
        }
      }, 220)
    });
    document.addEventListener('click', e => {
      if (!form.contains(e.target))list.hidden = true
    })
  }
  const grid = document.querySelector('#favoriteGrid');
  if (grid && grid.querySelector('[data-company-card]') && !document.querySelector('#favoriteControls')) {
    const controls = document.createElement('div');
    controls.className = 'list-controls panel';
    controls.innerHTML = '<label class="watchlist-search"><span>Search favourites</span><span class="control-field"><i class="control-search-icon" aria-hidden="true"></i><input type="search" placeholder="Company or ticker"></span></label><label class="watchlist-sort"><span>Sort</span><span class="control-field sort-field"><select><option value="recent">Recently saved</option><option value="name">Company name</option><option value="ticker">Ticker</option></select></span></label>';
    grid.before(controls)
  }if (grid && grid.querySelector('[data-company-card]'))grid.querySelectorAll('[data-company-card]').forEach(card => {
    if (!matchMedia('(pointer: coarse)').matches)card.addEventListener('pointermove', event => {
      const box = card.getBoundingClientRect();
      card.style.setProperty('--spot-x', `${event.clientX-box.left}px`);
      card.style.setProperty('--spot-y', `${event.clientY-box.top}px`)
    });
    const star = card.querySelector('.favorite-btn');
    star?.addEventListener('click', () => {
      star.classList.remove('star-pop');
      void star.offsetWidth;
      star.classList.add('star-pop');
      setTimeout(() => star.classList.remove('star-pop'), 450)
    })
  })
  const source = document.querySelector('#newsSource'), sort = document.querySelector('#newsSort');
  if (source || sort) {
    const rows = [...document.querySelectorAll('[data-news-row]')], body = rows[0]?.parentNode;
    const update = () => {
      rows.forEach(r => r.hidden = source?.value && r.dataset.source !== source.value);
      [...rows].sort((a, b) => sort?.value === 'confidence'?Number(b.dataset.confidence)-Number(a.dataset.confidence):sort?.value === 'relevance'?Number(b.dataset.relevanceScore)-Number(a.dataset.relevanceScore):String(b.dataset.date).localeCompare(String(a.dataset.date))).forEach(r => body.appendChild(r))
    };
    source?.addEventListener('change', update);
    sort?.addEventListener('change', update)
  }
});
function esc(v) {
  const e = document.createElement('span');
  e.textContent = v || '';
  return e.innerHTML
}
document.addEventListener('DOMContentLoaded', () => {
  const controls = document.querySelector('#favoriteControls'), grid = document.querySelector('#favoriteGrid');
  if (!controls || !grid)return;
  const search = controls.querySelector('#favoriteSearch'), sort = controls.querySelector('#favoriteSort'), clear = controls.querySelector('.favorite-clear'), shell = controls.querySelector('.favorite-search-shell'), empty = grid.querySelector('.favorite-filter-empty'), original = [...grid.querySelectorAll('[data-company-card]')];
  const update = () => {
    const cards = original.filter(card => card.isConnected), query = search.value.trim().toLocaleLowerCase(), key = sort.value === 'ticker'?'.ticker':'h3', ordered = sort.value === 'recent'?cards:[...cards].sort((a, b) => a.querySelector(key).textContent.trim().localeCompare(b.querySelector(key).textContent.trim(), undefined, {sensitivity:'base'}));
    let visible = 0;
    ordered.forEach(card => {
      const match = !query || card.textContent.toLocaleLowerCase().includes(query);
      card.hidden = !match;
      if (match)visible++;
      grid.insertBefore(card, empty)
    });
    shell.classList.toggle('has-value', search.value.length>0);
    if (empty)empty.hidden = visible !== 0
  };
  search.addEventListener('input', update);
  sort.addEventListener('change', update);
  clear.addEventListener('click', () => {
    search.value = '';
    update();
    search.focus()
  });
  update()
});
document.addEventListener('DOMContentLoaded', () => {
  const sparklines = [...document.querySelectorAll('[data-sparkline-company]')];
  if (!sparklines.length)return;
  addEventListener('pagehide', () => sparklines.forEach(el => el._sparklineAbort?.abort()), {once:true});
  const draw = async el => {
    if (el.dataset.loaded)return;
    el.dataset.loaded = '1';
    const controller = new AbortController;
    el._sparklineAbort = controller;
    try {
      const response = await fetch(`api/prices.php?company_id=${encodeURIComponent(el.dataset.sparklineCompany)}&period=1m`, {signal:controller.signal});
      if (!response.ok)return;
      const data = await response.json(), values = (data.points || []).map(point => Number(point.close)).filter(Number.isFinite);
      if (values.length<2)return;
      const width = 150, height = 34, pad = 3, min = Math.min(...values), max = Math.max(...values), range = max-min || 1, path = values.map((value, index) => `${index?'L':'M'}${(pad+index*(width-pad*2)/(values.length-1)).toFixed(2)} ${(height-pad-(value-min)*(height-pad*2)/range).toFixed(2)}`).join(' '), last = values.at(-1), change = last-values[0], percent = values[0]?change/values[0]*100:0, flat = Math.abs(change) <= Math.max(Math.abs(values[0])*.001, range*.03), direction = flat?'flat':change>0?'up':'down';
      el.innerHTML = `<svg viewBox="0 0 ${width} ${height}" preserveAspectRatio="none" role="img" aria-label="One-month historical price trend"><path pathLength="1" d="${path}"/></svg><span class="sparkline-meta"></span>`;
      const meta = el.querySelector('.sparkline-meta'), currency = String(data.currency || '').trim();
      meta.textContent = `${currency?currency+' ':''}${last.toFixed(2)} · ${percent>=0?'+':''}${percent.toFixed(2)}%`;
      el.classList.add('is-ready', `is-${direction}`)
    } catch (_) {} finally {
      delete el._sparklineAbort
    }
  };
  if ('IntersectionObserver'in window) {
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if (entry.isIntersecting) {
        observer.unobserve(entry.target);
        draw(entry.target)
      }
    }), {rootMargin:'120px'});
    sparklines.forEach(el => observer.observe(el))
  } else sparklines.forEach(draw)
});
document.addEventListener('DOMContentLoaded', () => {
  const section = document.querySelector('section.news'), rows = [...document.querySelectorAll('[data-news-row]')];
  if (!section || !rows.length)return;
  rows.forEach(r => {
    const c = r.querySelectorAll('td');
    r.dataset.source = c[0]?.querySelector('small')?.textContent.trim() || 'Unknown';
    r.dataset.date = c[0]?.textContent.trim() || '';
    r.dataset.confidence = parseFloat(c[4]?.querySelector('small')?.textContent) || 0;
    r.dataset.relevanceScore = parseFloat(c[3]?.textContent.match(/[\d.]+/)?.[0]) || 0
  });
  const sources = [...new Set(rows.map(r => r.dataset.source))].sort(), bar = section.querySelector('.news-filter-bar');
  if (bar) {
    const a = document.createElement('label'), b = document.createElement('label');
    a.innerHTML = `<span>Source</span><select><option value="">All sources</option>${sources.map(x=>`<option>${esc(x)}</option>`).join('')}</select>`;
    b.innerHTML = '<span>Sort</span><select><option value="newest">Newest</option><option value="confidence">Highest confidence</option><option value="relevance">Highest relevance</option></select>';
    bar.insertBefore(a, bar.lastElementChild);
    bar.insertBefore(b, bar.lastElementChild);
    const source = a.querySelector('select'), sort = b.querySelector('select'), body = rows[0].parentNode, update = () => {
      rows.forEach(r => r.hidden = source.value !== '' && r.dataset.source !== source.value);
      [...rows].sort((x, y) => sort.value === 'confidence'?Number(y.dataset.confidence)-Number(x.dataset.confidence):sort.value === 'relevance'?Number(y.dataset.relevanceScore)-Number(x.dataset.relevanceScore):String(y.dataset.date).localeCompare(String(x.dataset.date))).forEach(r => body.appendChild(r))
    };
    source.addEventListener('change', update);
    sort.addEventListener('change', update)
  }const head = document.querySelector('.dash-head');if (head) {
    const status = document.createElement('div');
    status.className = 'page-status';
    const analysed = rows[0].querySelector('.explain-result p:last-of-type')?.textContent.match(/Analysed\s+(.+)$/)?.[1] || 'Unavailable';
    status.innerHTML = `<span>Latest displayed article: ${esc(rows[0].querySelector('td')?.childNodes[0]?.textContent.trim()||'Unavailable')}</span><span>Last analysed: ${esc(analysed)}</span>`;
    head.after(status);
    if (rows.length<5) {
      const w = document.createElement('div');
      w.className = 'sample-warning';
      w.textContent = `Limited sample: only ${rows.length} analysed article${rows.length===1?'':'s'} are available. Interpret the overall sentiment carefully.`;
      status.after(w)
    }const id = new URLSearchParams(location.search).get('company_id'), link = document.createElement('a');
    link.className = 'button ghost small';
    link.href = `export_news.php?company_id=${encodeURIComponent(id)}`;
    link.textContent = 'Export results';
    head.querySelector('.actions')?.prepend(link)
  }const metric = document.querySelector('.metrics article:first-child');if (metric) {
    metric.title = 'Overall score = (positive article count − negative article count) ÷ total analysed articles. Scores above 0.15 are Positive, below −0.15 are Negative, otherwise Neutral.';
    const h = document.createElement('small');
    h.className = 'metric-help';
    h.textContent = 'ⓘ How this score works';
    metric.appendChild(h)
  }
});
