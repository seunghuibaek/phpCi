<?php
$S = Inbox_model::STATUS;
$pill = function ($status) use ($S) {
    $s = isset($S[$status]) ? $S[$status] : $S['pending'];
    return '<span class="pill ' . e($s[1]) . '">' . e($s[0]) . '</span>';
};
?>
<?php if (! $ready): ?>
  <div class="alert err">처리 상태·답장 기록을 저장할 테이블이 없어요. phpMyAdmin 에서 <b>sql/migrate_inbox.sql</b> 을 실행해 주세요. (그 전에는 메일 읽기만 할 수 있어요)</div>
<?php endif; ?>

<?php if ($mode === 'view'): ?>
  <p><a href="<?= mgr_url('inbox') ?>">← 목록</a></p>
  <?php if ($err !== ''): ?>
    <div class="alert err"><?= e($err) ?></div>
  <?php else: $cur = $st ? $st['status'] : 'pending'; ?>
  <div class="panel">
    <h2 style="margin-top:0"><?= $pill($cur) ?> <?= e($msg['subject'] !== '' ? $msg['subject'] : '(제목 없음)') ?></h2>
    <p class="muted">보낸 사람: <b><?= e($msg['from']) ?></b><?php if ($msg['reply_addr'] !== '' && $msg['reply_addr'] !== $msg['from_addr']): ?> · 답장 주소: <?= e($msg['reply_addr']) ?><?php endif; ?><br>받는 사람: <?= e($msg['to']) ?><br>날짜: <?= e($msg['date']) ?></p>
    <?php if ($msg['attachments']): ?><p class="muted">📎 첨부 <?= count($msg['attachments']) ?>개 (이 화면에서는 열 수 없어요): <?= e(implode(', ', $msg['attachments'])) ?></p><?php endif; ?>
    <div style="white-space:pre-wrap;word-break:break-word;line-height:1.6"><?= e($msg['text'] !== '' ? $msg['text'] : '(본문 없음)') ?></div>
    <form method="post" action="<?= mgr_url('inbox/seen/' . (int) $msg['uid']) ?>" class="inl" style="margin-top:12px"><?= csrf_input($csrf) ?><input type="hidden" name="do" value="unseen"><button class="btn sm ghost">안 읽음으로 표시</button></form>
  </div>

  <?php if ($ready): ?>
  <form method="post" action="<?= mgr_url('inbox/status/' . (int) $msg['uid']) ?>" class="panel stack">
    <?= csrf_input($csrf) ?>
    <h3 style="margin:0">처리 상태 · 메모</h3>
    <select name="status"><?php foreach ($S as $k => $s): ?><option value="<?= $k ?>" <?= $cur === $k ? 'selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select>
    <textarea name="memo" rows="3" placeholder="관리자만 보는 메모 (받는 사람에게 가지 않아요)"><?= e($st ? (string) $st['memo'] : '') ?></textarea>
    <div class="btn-row"><button class="btn" type="submit">저장</button><?php if ($st): ?><span class="muted">마지막 변경 <?= e(substr($st['updated_at'], 0, 16)) ?></span><?php endif; ?></div>
  </form>

  <?php if ($replies): ?>
  <div class="panel">
    <h3 style="margin-top:0">보낸 답장 <?= count($replies) ?>건</h3>
    <?php foreach ($replies as $r): ?>
      <details style="margin:6px 0">
        <summary><span class="pill <?= $r['result'] === 'sent' ? 'ok' : 'fail' ?>"><?= $r['result'] === 'sent' ? '보냄' : '실패' ?></span>
          <?= e(substr($r['created_at'], 0, 16)) ?> · <?= e($r['to_email']) ?> · <?= e($r['subject']) ?><?php if ($r['username']): ?> <small class="muted">(<?= e($r['username']) ?>)</small><?php endif; ?></summary>
        <?php if ($r['result'] !== 'sent'): ?><p class="muted">오류: <?= e($r['error']) ?></p><?php elseif ($r['saved_folder'] === ''): ?><p class="muted">보낸 편지함에는 저장하지 못했어요.</p><?php endif; ?>
        <div style="white-space:pre-wrap;word-break:break-word;line-height:1.6;padding:8px 0"><?= e($r['body']) ?></div>
      </details>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($msg['reply_addr'] === ''): ?>
    <div class="panel muted">보낸 사람의 이메일 주소를 찾지 못해 답장할 수 없어요.</div>
  <?php else: ?>
  <form method="post" action="<?= mgr_url('inbox/reply/' . (int) $msg['uid']) ?>" class="panel stack" data-confirm="<?= e($msg['reply_addr'] . ' 에게 답장을 보낼까요?') ?>">
    <?= csrf_input($csrf) ?>
    <h3 style="margin:0">답장 보내기</h3>
    <p class="muted" style="margin:0">보내는 사람: <?= e($from_name) ?> &lt;<?= e($mail_user) ?>&gt; → 받는 사람: <b><?= e($msg['reply_addr']) ?></b><br>원래 메일 내용은 답장 아래에 인용(&gt;)으로 붙어요.</p>
    <input type="text" name="subject" value="<?= e($reply_subject) ?>" maxlength="200">
    <textarea name="body" rows="10" maxlength="20000" placeholder="답장 내용" required></textarea>
    <label><input type="checkbox" name="use_sig" value="1" checked> 서명 넣기</label>
    <?php if (Mail_signature::is_html($sig_now)): ?>
      <iframe class="sig-preview" sandbox="" title="서명 미리보기" srcdoc="<?= e('<!doctype html><meta charset="utf-8"><body style="margin:8px;background:#fff">' . $sig_now . '</body>') ?>"></iframe>
    <?php else: ?>
      <div class="muted" style="white-space:pre-wrap;border-left:3px solid var(--line);padding-left:10px">-- <br><?= e($sig_now) ?></div>
    <?php endif; ?>
    <div class="btn-row">
      <label>보낸 뒤 상태 <select name="status"><?php foreach ($S as $k => $s): ?><option value="<?= $k ?>" <?= $k === 'done' ? 'selected' : '' ?>><?= e($s[0]) ?></option><?php endforeach; ?></select></label>
      <button class="btn" type="submit">답장 보내기</button>
    </div>
  </form>
  <?php endif; ?>
  <?php endif; ?>
  <?php endif; ?>

<?php elseif ($mode === 'sent'): ?>
  <nav class="btn-row" aria-label="문의 메일 보기" style="margin-bottom:10px">
    <a class="btn sm<?= $mode === 'list' ? '' : ' ghost' ?>" href="<?= mgr_url('inbox') ?>">📥 받은 문의</a>
    <a class="btn sm<?= $mode === 'sent' ? '' : ' ghost' ?>" href="<?= mgr_url('inbox/sent') ?>">📤 보낸 답장<?= ! empty($sent_count['all']) ? ' ' . (int) $sent_count['all'] : '' ?></a>
  </nav>
  <p class="muted">이 화면에서 보낸 답장 <?= (int) $sent_count['all'] ?>건<?= $sent_count['failed'] ? ' (실패 ' . (int) $sent_count['failed'] . '건)' : '' ?> · 최근순. 보낸 메일은 메일 계정의 보낸 편지함에도 저장돼요.</p>
  <?php if (! $rows): ?>
    <div class="panel"><p class="muted" style="margin:0">아직 보낸 답장이 없어요. 받은 문의를 열어 답장을 보내면 여기에 쌓여요.</p></div>
  <?php else: ?>
  <div class="panel">
    <?php foreach ($rows as $r): $ok = $r['result'] === 'sent'; ?>
      <details style="margin:6px 0;border-bottom:1px solid var(--line);padding-bottom:6px">
        <summary><span class="pill <?= $ok ? 'ok' : 'fail' ?>"><?= $ok ? '보냄' : '실패' ?></span>
          <?= e(substr($r['created_at'], 0, 16)) ?> · <b><?= e($r['to_email']) ?></b> · <?= e($r['subject']) ?><?php if ($r['username']): ?> <small class="muted">(<?= e($r['username']) ?>)</small><?php endif; ?></summary>
        <p class="muted" style="margin:6px 0">
          <?php if (! empty($r['orig_subject'])): ?>원래 문의: <?= e($r['orig_from']) ?> · <?= e($r['orig_subject']) ?> · <?php endif; ?>
          <a href="<?= mgr_url('inbox/orig/' . e($r['msg_key'])) ?>">원래 메일 열기 →</a>
          <?php if (! $ok): ?><br>오류: <?= e($r['error']) ?><?php elseif ($r['saved_folder'] === ''): ?><br>보낸 편지함에는 저장하지 못했어요.<?php else: ?><br>보낸 편지함(<?= e($r['saved_folder']) ?>)에 저장됨<?php endif; ?>
        </p>
        <div style="white-space:pre-wrap;word-break:break-word;line-height:1.6;padding:8px 0"><?= e($r['body']) ?></div>
      </details>
    <?php endforeach; ?>
  </div>
  <?php if ($pages > 1): ?><p class="btn-row">
    <?php if ($page > 1): ?><a href="<?= mgr_url('inbox/sent') ?>?page=<?= $page - 1 ?>">← 최근</a><?php endif; ?>
    <span class="muted"><?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="<?= mgr_url('inbox/sent') ?>?page=<?= $page + 1 ?>">이전 →</a><?php endif; ?>
  </p><?php endif; ?>
  <?php endif; ?>

<?php else: ?>
  <nav class="btn-row" aria-label="문의 메일 보기" style="margin-bottom:10px">
    <a class="btn sm<?= $mode === 'list' ? '' : ' ghost' ?>" href="<?= mgr_url('inbox') ?>">📥 받은 문의</a>
    <a class="btn sm<?= $mode === 'sent' ? '' : ' ghost' ?>" href="<?= mgr_url('inbox/sent') ?>">📤 보낸 답장<?= ! empty($sent_count['all']) ? ' ' . (int) $sent_count['all'] : '' ?></a>
  </nav>
  <?php if ($err !== ''): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
  <p class="muted">총 <?= (int) $total ?>통 · 메일을 열면 메일 계정에서도 '읽음' 으로 바뀌어요.
    <?php if ($ready): ?> · 대기 <?= (int) $counts['pending'] ?> · 답변 완료 <?= (int) $counts['done'] ?> · 보류 <?= (int) $counts['hold'] ?> · 스팸 <?= (int) $counts['spam'] ?> <small>(상태를 저장한 메일 기준, 상태가 없는 메일은 대기)</small><?php endif; ?></p>
  <div class="panel flush"><table class="tbl wide">
    <thead><tr><th style="width:11%">상태</th><th style="width:22%">보낸 사람</th><th>제목</th><th style="width:20%">날짜</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $st = isset($statuses[$r['key']]) ? $statuses[$r['key']] : NULL; ?>
      <tr>
        <td><?= $pill($st ? $st['status'] : 'pending') ?><?php if ($st && trim((string) $st['memo']) !== ''): ?> <span title="<?= e($st['memo']) ?>">📝</span><?php endif; ?><?php if (! empty($reply_counts[$r['key']])): ?> <span class="muted" title="보낸 답장 <?= (int) $reply_counts[$r['key']] ?>건" style="white-space:nowrap">↩ 답장 <?= (int) $reply_counts[$r['key']] ?></span><?php endif; ?></td>
        <td><?= $r['seen'] ? '' : '● ' ?><?= e($r['from']) ?></td>
        <td><a href="<?= mgr_url('inbox/view/' . (int) $r['uid']) ?>"><?= $r['seen'] ? '' : '<b>' ?><?= e($r['subject'] !== '' ? $r['subject'] : '(제목 없음)') ?><?= $r['seen'] ? '' : '</b>' ?></a></td>
        <td class="muted"><?= e($r['date']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (! $rows): ?><tr><td colspan="4" class="muted">받은 메일이 없어요.</td></tr><?php endif; ?>
    </tbody></table></div>
  <?php if ($pages > 1): ?><p>
    <?php if ($page > 1): ?><a href="<?= mgr_url('inbox') ?>?page=<?= $page - 1 ?>">← 최신</a><?php endif; ?>
    <span class="muted"> <?= $page ?> / <?= $pages ?> </span>
    <?php if ($page < $pages): ?><a href="<?= mgr_url('inbox') ?>?page=<?= $page + 1 ?>">이전 →</a><?php endif; ?>
  </p><?php endif; ?>

  <form method="post" action="<?= mgr_url('inbox/settings') ?>" class="panel stack">
    <?= csrf_input($csrf) ?>
    <h3 style="margin:0">답장 보내는 이름 · 서명</h3>
    <label>보내는 이름 <input type="text" name="from_name" value="<?= e($from_name) ?>" maxlength="40"></label>
    <?php if (Mail_signature::is_html($sig_now)): ?>
      <p class="muted" style="margin:0">미리보기 (받는 사람에게 보이는 모양)</p>
      <iframe class="sig-preview" sandbox="" title="서명 미리보기" srcdoc="<?= e('<!doctype html><meta charset="utf-8"><body style="margin:8px;background:#fff">' . $sig_now . '</body>') ?>"></iframe>
    <?php endif; ?>
    <div class="btn-row"><button class="btn" type="submit">저장</button><span class="muted">텍스트 또는 HTML(<?= number_format(Mail_signature::MAX) ?>자까지). HTML 은 메일에 안전한 태그만 남기고 저장돼요(스크립트·외부 CSS 제외, 인라인 style 은 유지). 문의 답장과 비밀번호 재설정 메일 아래에 붙어요. <b>비워 두면 로고가 있는 기본 서명</b>을 써요.</span></div>
  </form>
  <form method="post" action="<?= mgr_url('inbox/smtp_test') ?>" class="inl"><?= csrf_input($csrf) ?><button class="btn sm ghost">발송 서버 연결 시험 (메일은 보내지 않아요)</button></form>
<?php endif; ?>
