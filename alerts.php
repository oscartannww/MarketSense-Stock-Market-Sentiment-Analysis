<?php
declare(strict_types = 1);
require __DIR__.'/includes/auth.php';
$userId = (int)$_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';
    if ($action === 'save') {
        $companyId = filter_input(INPUT_POST, 'company_id', FILTER_VALIDATE_INT);
        $negative = isset($_POST['negative_news'])?1:0;
        $positive = isset($_POST['positive_news'])?1:0;
        $keyword = trim($_POST['keyword'] ?? '');
        if ($companyId) {
            $s = db()->prepare('INSERT INTO alert_preferences(user_id,company_id,negative_news,positive_news,keyword) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE negative_news=VALUES(negative_news),positive_news=VALUES(positive_news),keyword=VALUES(keyword)');
            $s->execute([$userId, $companyId, $negative, $positive, $keyword?:null]);
            flash('success', 'Alert preference saved. Alerts trigger when any selected condition matches.');
        }
    }
    if (in_array($action, ['read', 'delete'], true)) {
        $notificationId = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
        if ($notificationId) {
            $sql = $action === 'read'?'UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?':'DELETE FROM notifications WHERE notification_id=? AND user_id=?';
            db()->prepare($sql)->execute([$notificationId, $userId]);
        }
    }
    if ($action === 'read_all')db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$userId]);
    redirect('alerts.php');
}
$s = db()->prepare('SELECT c.*,p.negative_news,p.positive_news,p.keyword FROM user_favorite_companies f JOIN companies c ON c.company_id=f.company_id LEFT JOIN alert_preferences p ON p.user_id=f.user_id AND p.company_id=f.company_id WHERE f.user_id=? ORDER BY c.company_name');
$s->execute([$userId]);
$favorites = $s->fetchAll();
$s = db()->prepare('SELECT n.*,c.ticker_symbol,a.article_url FROM notifications n JOIN companies c ON c.company_id=n.company_id LEFT JOIN news_articles a ON a.news_id=n.news_id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 50');
$s->execute([$userId]);
$notifications = $s->fetchAll();
$pageTitle = 'Alerts';
require __DIR__.'/includes/header.php';?>
<style>
/* Alerts presentation only; existing forms and notification actions are unchanged. */
.alerts-view{--alert-line:rgba(110,187,231,.22);--alert-glass:rgba(12,29,47,.8)}
.alerts-view .page-head{position:relative;display:flex;align-items:center;justify-content:space-between;width:100%;max-width:none;gap:24px;padding-bottom:30px;isolation:isolate}
.alerts-view .page-head>div{max-width:720px}
.alerts-view .page-head p{max-width:630px;line-height:1.7}
.alerts-view .eyebrow{color:#91ccf1;letter-spacing:.2em}
.alerts-view .alert-signal{position:relative;right:-16px;width:220px;height:170px;flex:0 0 220px;margin-left:auto;overflow:visible;pointer-events:none;color:#77cfff}
.alerts-view .signal-ring{transform-origin:110px 85px;animation:alert-signal-pulse 5s ease-in-out infinite}
.alerts-view .signal-ring.outer{animation-delay:-2.5s}
.alerts-view .signal-bell{filter:drop-shadow(0 0 12px #56b7ee60)}
.alerts-view .signal-count{transform-origin:148px 53px;animation:alert-count-pulse 2.4s ease-in-out infinite;filter:drop-shadow(0 0 8px #ff647680)}
.alerts-view .signal-count circle{fill:#ef5364;stroke:#ffd2d7;stroke-width:1.5}
.alerts-view .signal-count text{fill:#fff;font-size:12px;font-weight:800;text-anchor:middle;dominant-baseline:middle}
.alerts-view .info-box{position:relative;padding:20px 24px 20px 28px;border:1px solid var(--alert-line);border-radius:18px;background:linear-gradient(110deg,rgba(25,56,81,.7),rgba(11,26,43,.65));box-shadow:inset 0 1px 0 #b9e9ff08;margin-bottom:26px;overflow:hidden}
.alerts-view .info-box:before{content:"";position:absolute;left:0;top:22px;bottom:22px;width:3px;background:#78cbf1;border-radius:3px}
.alerts-view .info-box>b{color:#d8efff;font-size:16px}
.alerts-view .info-box p{color:#b3c5d9;line-height:1.75;margin:8px 0}
.alerts-view .info-box small{display:block;color:#92aac0;line-height:1.7}
.alerts-view .admin-grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.2fr);gap:24px;align-items:start}
.alerts-view .admin-grid>.panel{min-width:0;padding:26px;border:1px solid var(--alert-line);border-radius:22px;background:linear-gradient(145deg,rgba(23,43,63,.9),rgba(10,23,38,.92));box-shadow:inset 0 1px 0 #d3efff0a,0 18px 42px #020a131f;animation:alert-entrance .5s ease-out both}
.alerts-view .admin-grid>.panel:nth-child(2){animation-delay:.08s}
.alerts-view .panel h2{font-size:22px;letter-spacing:-.025em;margin:0}
.alerts-view .panel-intro{color:#9fb3c9;font-size:14px;line-height:1.6;margin:8px 0 22px}
.alerts-view .section-title{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px}
.alerts-view .section-title p{font-size:14px;margin:6px 0 0}
.alerts-view .section-title form{flex-shrink:0;margin:0}
.alerts-view .alert-pref{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px 10px;padding:20px;margin:14px 0 0;border:1px solid #7eacc322;border-radius:16px;background:#091a2b80;transition:border-color .2s,background .2s}
.alerts-view .alert-pref:hover,.alerts-view .alert-pref:focus-within{border-color:#79c9f052;background:#0c2035}
.alerts-view .alert-pref>div{grid-column:1/-1;min-width:0}
.alerts-view .alert-pref b{font-size:15px;line-height:1.6;color:#e3effa;overflow-wrap:anywhere}
.alerts-view .alert-pref .alert-types{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.alerts-view .alert-types label{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid #8ca7ba26;border-radius:10px;font-size:12px;line-height:1.4;cursor:pointer;background:#0c1b2b;transition:border-color .2s,background .2s}
.alerts-view .alert-types input{width:16px;height:16px;margin:0;flex-shrink:0;accent-color:#54bfa1;cursor:pointer}
.alerts-view .negative-alert input{accent-color:#db8792}
.alerts-view .positive-alert:has(input:checked){border-color:#56cda75c;background:#163b333d;color:#8de2bf}
.alerts-view .negative-alert:has(input:checked){border-color:#e696a15c;background:#40273045;color:#f0acb4}
.alerts-view input[name="keyword"]{width:100%;min-width:0;height:44px;border:1px solid #496f8c80;border-radius:11px;padding:0 12px;background:#081725;color:#e0edfb;font:inherit;font-size:13px;transition:border-color .2s,box-shadow .2s}
.alerts-view input[name="keyword"]::placeholder{color:#8da6bb;opacity:1}
.alerts-view input[name="keyword"]:focus{border-color:#7ecff1;box-shadow:0 0 0 3px #60c7ff12;outline:none}
.alerts-view .alert-pref .button,.alerts-view .text-button{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 16px;border:1px solid #6192b266;border-radius:11px;background:linear-gradient(135deg,#203e55,#11273b);color:#d4efff;box-shadow:inset 0 1px 0 #cbf2ff0d;font:inherit;font-size:13px;font-weight:700;cursor:pointer;transition:transform .2s,border-color .2s,box-shadow .2s}
.alerts-view .text-button{min-height:36px;padding:8px 12px;font-size:12px;background:#11263a}
.alerts-view .alert-pref .button:hover,.alerts-view .text-button:hover{border-color:#8cdbfc;box-shadow:0 4px 18px #38b4ef18;transform:translateY(-1px);text-decoration:none}
.alerts-view .notification-list{display:grid;gap:12px}
.alerts-view .notification-list article{position:relative;display:block;min-width:0;border:1px solid #7296b328;border-radius:14px;background:#0a192a80;overflow:hidden;transition:border-color .2s,background .2s,transform .2s}
.alerts-view .notification-list article.unread{border-color:#67bdf74d;background:linear-gradient(115deg,#16344e,#10253b)}
.alerts-view .notification-list article.unread:before{content:"";position:absolute;inset:18px auto 18px 0;width:3px;background:#80d9ff;box-shadow:0 0 12px #77cfff70;border-radius:3px}
.alerts-view .notification-list article:hover{border-color:#80c8f17a;transform:translateY(-2px)}
.alerts-view .notification-list article>a{display:grid;gap:10px;padding:18px 20px 12px;border:0;background:transparent}
.alerts-view .notification-list b{font-size:14px;font-weight:600;line-height:1.65;color:#c6d5e5;overflow-wrap:anywhere}
.alerts-view .notification-list .unread b{color:#edf6ff}
.alerts-view .notification-list small{font-size:12px;color:#8fa9bf;letter-spacing:.015em}
.alerts-view .notification-actions{display:flex;justify-content:flex-end;gap:8px;padding:0 16px 14px}
.alerts-view .notification-actions button,.alerts-view .notification-actions .article-link{display:inline-flex;align-items:center;justify-content:center;min-height:34px;padding:6px 10px;border:1px solid #799bb22b;border-radius:8px;background:#091a2b6e;color:#b5d8f2;font:inherit;font-size:12px;cursor:pointer;transition:background .2s,border-color .2s}
.alerts-view .notification-actions .article-link{color:#9fdcff;border-color:#71bde64a}
.alerts-view .notification-actions form:has(input[value="delete"]) button{color:#dba3ad}
.alerts-view .notification-actions button:hover,.alerts-view .notification-actions .article-link:hover{background:#21374b;border-color:#79b9db70;text-decoration:none}
.alerts-view :is(a,button,input):focus-visible{outline:2px solid #91d8fa;outline-offset:4px}
.alerts-view button:active{transform:scale(.97)}
.alerts-view .panel>p.muted,.alerts-view .notification-list>p.muted{padding:32px 18px;margin:18px 0 0;text-align:center;line-height:1.7;border:1px dashed #739bb64d;border-radius:14px;background:#091a2b55}
@keyframes alert-entrance{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
@keyframes alert-signal-pulse{0%,100%{opacity:.25;transform:scale(.94)}50%{opacity:.75;transform:scale(1.04)}}
@keyframes alert-count-pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.12)}}
@media(max-width:1000px){.alerts-view .admin-grid{grid-template-columns:1fr}.alerts-view .alert-signal{right:0;width:180px;flex-basis:180px}.alerts-view .admin-grid>.panel{padding:22px}}
@media(max-width:600px){.alerts-view .page-head{padding-bottom:20px}.alerts-view .alert-signal{position:absolute;right:0;top:4px;width:110px;height:90px;opacity:.22;z-index:-1}.alerts-view .page-head>div{max-width:100%}.alerts-view .info-box{padding:18px 20px}.alerts-view .admin-grid{gap:18px}.alerts-view .admin-grid>.panel{padding:18px 14px}.alerts-view .alert-pref{padding:15px}.alerts-view .alert-pref .button{width:auto}.alerts-view .section-title{align-items:flex-start;flex-wrap:wrap}.alerts-view .panel h2{font-size:20px}.alerts-view .notification-list article>a{padding:16px}.alerts-view .notification-actions{padding:0 14px 14px}}
@media(prefers-reduced-motion:reduce){.alerts-view *{animation:none!important;transition:none!important}}
</style>
<div class="alerts-view">
<section class="page-head"><div><span class="eyebrow">MONITORING</span><h1>News alerts</h1><p>Monitor favourite companies for positive, negative or keyword-matched coverage.</p></div><svg class="alert-signal" viewBox="0 0 220 170" fill="none" aria-hidden="true">
<circle class="signal-ring outer" cx="110" cy="85" r="75" stroke="currentColor" stroke-opacity=".35" stroke-dasharray="3 8"/>
<circle class="signal-ring" cx="110" cy="85" r="57" stroke="currentColor" stroke-opacity=".6"/>
<path d="M16 85h32m124 0h32M110 0v18m0 134v18" stroke="currentColor" stroke-opacity=".3"/>
<circle cx="35" cy="85" r="4" fill="#82d7fa"/><circle cx="174" cy="46" r="3" fill="#ebce85"/><circle cx="157" cy="145" r="3" fill="#78b6fa"/>
<g class="signal-bell"><rect x="77" y="52" width="66" height="66" rx="22" fill="#14324b" stroke="#84cfff" stroke-opacity=".5"/>
<path d="M96 83c0-9 5-15 14-15s14 6 14 15v10l5 7H91l5-7V83Zm8 24c2 5 10 5 12 0M110 63v5" stroke="#b3e4ff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
<circle cx="132" cy="59" r="5" fill="#85d9f5"/></g>
<g class="signal-count"><circle cx="148" cy="53" r="15"/><text x="148" y="53"><?=e($unread>99?'99+':(string)$unread)?></text></g></svg></section>
<div class="info-box"><b>How alerts work</b><p>Positive and Negative notify you when a newly analysed article receives that FinBERT label. Keyword checks the article headline. If you select more than one option, a notification is created when <b>any one</b> of them matches.</p><small>Alerts are checked when you retrieve news or open a monitored company. Automatic scheduled checking requires a server cron job after publishing.</small></div>
<section class="admin-grid"><section class="panel"><h2>Alert preferences</h2><p class="panel-intro">Choose what matters for each favourite company.</p><?php foreach ($favorites as $c):?><form method="post" class="alert-pref"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="save"><input type="hidden" name="company_id" value="<?=$c['company_id']?>"><div><b><?=e($c['ticker_symbol'])?> · <?=e($c['company_name'])?></b><div class="alert-types"><label class="positive-alert"><input type="checkbox" name="positive_news" <?=$c['positive_news']?'checked':''?>> New positive news</label><label class="negative-alert"><input type="checkbox" name="negative_news" <?=$c['negative_news'] === null || $c['negative_news']?'checked':''?>> New negative news</label></div></div><input aria-label="Optional headline keyword" name="keyword" maxlength="100" placeholder="Optional headline keyword" value="<?=e($c['keyword'])?>"><button class="button small">Save</button></form><?php endforeach?><?php if (!$favorites):?><p class="muted">Add favourite companies before configuring alerts.</p><?php endif?></section>
<section class="panel"><div class="section-title"><div><h2>Notifications</h2><p class="muted">Your latest matching articles.</p></div><?php if ($notifications):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="read_all"><button class="text-button">Mark all read</button></form><?php endif?></div><div class="notification-list"><?php foreach ($notifications as $n):$articleUrl = (string)($n['article_url'] ?? '');
$hasArticleUrl = (bool)preg_match('/^https?:\/\//i', $articleUrl);?><article class="<?=$n['is_read']?'':'unread'?>"><a href="<?=$hasArticleUrl?e($articleUrl):'dashboard.php?company_id='.(int)$n['company_id']?>" <?=$hasArticleUrl?'target="_blank" rel="noopener noreferrer"':''?>><b><?=e($n['message'])?></b><small><?=date('d M Y H:i', strtotime($n['created_at']))?></small></a><div class="notification-actions"><?php if ($hasArticleUrl):?><a class="article-link" href="<?=e($articleUrl)?>" target="_blank" rel="noopener noreferrer">Open article ↗</a><?php endif?><?php if (!$n['is_read']):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="read"><input type="hidden" name="notification_id" value="<?=$n['notification_id']?>"><button>Mark read</button></form><?php endif?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="notification_id" value="<?=$n['notification_id']?>"><button>Delete</button></form></div></article><?php endforeach?><?php if (!$notifications):?><p class="muted">No notifications yet.</p><?php endif?></div></section></section>
</div>
<?php require __DIR__.'/includes/footer.php';?>
