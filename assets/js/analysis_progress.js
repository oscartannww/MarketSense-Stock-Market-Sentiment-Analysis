document.addEventListener('DOMContentLoaded', function() {
  var btn = document.querySelector('#analyseBtn'), cancel = document.querySelector('#cancelAnalyseBtn'), msg = document.querySelector('#jobMessage');
  if (!btn || !cancel || !msg)return;
  var controller = null, timer = null, percent = 0, noticeKey = 'marketsense-analysis-notice';
  function notify(type, title, message, persist) {
    var old = document.querySelector('.analysis-notice');
    if (old)old.remove();
    var box = document.createElement('div');
    box.className = 'analysis-notice '+type;
    box.setAttribute('role', 'status');
    box.innerHTML = '<span class="analysis-notice-icon">'+(type === 'success'?'✓':type === 'error'?'!':'i')+'</span><div><b></b><p></p></div><button type="button" aria-label="Dismiss notification">×</button>';
    box.querySelector('b').textContent = title;
    box.querySelector('p').textContent = message;
    box.querySelector('button').addEventListener('click', function() {
      box.remove()
    });
    document.body.appendChild(box);
    if (persist)sessionStorage.setItem(noticeKey, JSON.stringify({type:type, title:title, message:message}));
    setTimeout(function() {
      box.classList.add('show')
    }, 20);
    setTimeout(function() {
      if (box.isConnected) {
        box.classList.remove('show');
        setTimeout(function() {
          box.remove()
        }, 250)
      }
    }, 9000)
  }
  try {
    var saved = JSON.parse(sessionStorage.getItem(noticeKey) || 'null');
    if (saved) {
      sessionStorage.removeItem(noticeKey);
      notify(saved.type, saved.title, saved.message, false)
    }
  } catch (e) {
    sessionStorage.removeItem(noticeKey)
  }
  function draw(stage) {
    msg.hidden = false;
    msg.className = 'job-message analysis-loading';
    msg.innerHTML = '<div class="analysis-progress-head"><b>'+stage+'</b><span>'+Math.round(percent)+'%</span></div><div class="analysis-progress-track"><i style="width:'+percent+'%"></i></div><small>Keep this page open while FinBERT analyses the latest articles.</small>'
  }
  function reset() {
    clearInterval(timer);
    timer = null;
    controller = null;
    btn.disabled = false;
    btn.textContent = 'Retrieve & analyse news';
    cancel.hidden = true;
    cancel.disabled = false
  }
  btn.addEventListener('click', async function(e) {
    e.preventDefault();
    e.stopImmediatePropagation();
    if (controller)return;
    controller = new AbortController();
    percent = 4;
    btn.disabled = true;
    btn.textContent = 'Analysing news…';
    cancel.hidden = false;
    draw('Connecting to the news provider');
    var started = Date.now();
    timer = setInterval(function() {
      var elapsed = (Date.now()-started)/1000;
      if (elapsed>3 && percent<28) {
        percent += 2;
        draw('Retrieving the latest articles')
      } else if (elapsed>7 && percent<62) {
        percent += 1.5;
        draw('FinBERT is analysing article sentiment')
      } else if (elapsed>12 && percent<90) {
        percent += .7;
        draw('Processing and saving results')
      }
    }, 450);
    try {
      var r = await fetch('api/news.php', {method:'POST', headers:{'Content-Type':'application/json'}, signal:controller.signal, body:JSON.stringify({company_id:btn.dataset.company, csrf:document.querySelector('meta[name="csrf"]')?.content || ''})});
      var d = await r.json();
      if (!r.ok)throw new Error(d.error || 'Analysis failed');
      clearInterval(timer);
      percent = 100;
      draw('Analysis complete');
      msg.classList.add('success');
      msg.querySelector('small').textContent = d.message;
      var noNews = !d.updated || Number(d.count || 0) === 0;
      notify(noNews?'info':'success', noNews?'No new news found':'News analysed successfully', d.message, true);
      controller = null;
      cancel.hidden = true;
      setTimeout(function() {
        location.reload()
      }, 1100)
    } catch (x) {
      if (x.name === 'AbortError') {
        reset();
        msg.hidden = false;
        msg.className = 'job-message';
        msg.textContent = 'Analysis cancelled. Your previous results are still available.';
        notify('info', 'Analysis cancelled', 'Your previous results are still available.', false);
        return
      }reset();
      msg.hidden = false;
      msg.className = 'job-message error';
      msg.textContent = x.message;
      notify('error', 'Analysis failed', x.message, false)
    }
  }, true);
  cancel.addEventListener('click', function(e) {
    e.preventDefault();
    e.stopImmediatePropagation();
    if (!controller)return;
    cancel.disabled = true;
    var heading = msg.querySelector('b');
    if (heading)heading.textContent = 'Cancelling analysis…';
    controller.abort()
  }, true);
  cancel.hidden = true;
});
