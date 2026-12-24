document.addEventListener('DOMContentLoaded', function() {
  var canvas = document.querySelector('#comparisonChart'), chart = null;
  if (!canvas || !window.Chart)return;
  async function comparison(period) {
    var state = document.querySelector('#comparisonState');
    state.hidden = false;
    state.textContent = 'Loading comparison…';
    try {
      var r = await fetch('api/prices.php?company_id='+canvas.dataset.company+'&period='+period), d = await r.json();
      if (!r.ok)throw new Error(d.error || 'Price data unavailable');
      var sentiment = JSON.parse(canvas.dataset.points || '[]'), byDay = {};
      sentiment.forEach(function(x) {
        byDay[x.day] = Number(x.score)
      });
      var labels = d.points.map(function(x) {
        return x.date
      }), scores = labels.map(function(day) {
        return Object.prototype.hasOwnProperty.call(byDay, day)?byDay[day]:null
      });
      if (chart)chart.destroy();
      chart = new Chart(canvas, {type:'line', data:{labels:labels, datasets:[{label:'Closing price ('+d.currency+')', data:d.points.map(function(x) {
        return x.close
      }), borderColor:'#16a34a', yAxisID:'price', pointRadius:0, tension:.18, borderWidth:2}, {label:'News sentiment', data:scores, borderColor:'#9a7d35', backgroundColor:'rgba(197,164,83,.10)', yAxisID:'sentiment', pointRadius:3, spanGaps:true, tension:.25}]}, options:{maintainAspectRatio:false, interaction:{mode:'index', intersect:false}, scales:{x:{grid:{display:false}, ticks:{color:'#64748b', maxTicksLimit:7}}, price:{position:'left', grid:{color:'#e5e7eb'}, ticks:{color:'#15803d'}}, sentiment:{position:'right', min:-1, max:1, grid:{drawOnChartArea:false}, ticks:{color:'#9a7d35'}}}, plugins:{legend:{labels:{color:'#374151', usePointStyle:true, pointStyle:'line'}}}}});
      state.hidden = true
    } catch (e) {
      state.textContent = e.message
    }
  }
  document.querySelector('#openPriceChart')?.addEventListener('click', function() {
    comparison('1m')
  });
  document.querySelectorAll('[data-price-period]').forEach(function(b) {
    b.addEventListener('click', function() {
      comparison(b.dataset.pricePeriod)
    })
  });
});
