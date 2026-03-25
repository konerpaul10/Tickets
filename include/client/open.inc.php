<?php
if(!defined('OSTCLIENTINC')) die('Access Denied!');
$info=array();
if($thisclient && $thisclient->isValid()) {
    $info=array('name'=>$thisclient->getName(),
                'email'=>$thisclient->getEmail(),
                'phone'=>$thisclient->getPhoneNumber());
}

$info=($_POST && $errors)?Format::htmlchars($_POST):$info;

$form = null;
if (!$info['topicId']) {
    if (array_key_exists('topicId',$_GET) && preg_match('/^\d+$/',$_GET['topicId']) && Topic::lookup($_GET['topicId']))
        $info['topicId'] = intval($_GET['topicId']);
    else
        $info['topicId'] = $cfg->getDefaultTopicId();
}

$forms = array();
if ($info['topicId'] && ($topic=Topic::lookup($info['topicId']))) {
    foreach ($topic->getForms() as $F) {
        if (!$F->hasAnyVisibleFields())
            continue;
        if ($_POST) {
            $F = $F->instanciate();
            $F->isValidForClient();
        }
        $forms[] = $F->getForm();
    }
}

?>
<h1><?php echo __('Open a New Ticket');?></h1>
<p><?php echo __('Please fill in the form below to open a new ticket.');?></p>
<form id="ticketForm" method="post" action="open.php" enctype="multipart/form-data" class="form-bootstrap">
  <?php csrf_token(); ?>
  <input type="hidden" name="a" value="open">
  <div class="ticket-form-container">
    <div class="ticket-form-body">
<?php
        if (!$thisclient) {
            $uform = UserForm::getUserForm()->getForm($_POST);
            if ($_POST) $uform->isValid();
            $uform->render(array('staff' => false, 'mode' => 'create'));
        }
        else { ?>
            <hr/>
        <div class="mb-3">
            <label class="form-label"><?php echo __('Email'); ?>:</label>
            <div class="form-control-plaintext"><?php echo $thisclient->getEmail(); ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label"><?php echo __('Client'); ?>:</label>
            <div class="form-control-plaintext"><?php echo Format::htmlchars($thisclient->getName()); ?></div>
        </div>
        <?php } ?>
    <hr/>
    <div class="mb-3">
        <label class="form-label fw-bold"><?php echo __('Help Topic'); ?></label>
        <select class="form-select" id="topicId" name="topicId" onchange="javascript:
                var data = $(':input[name]', '#dynamic-form').serialize();
                $.ajax(
                  'ajax.php/form/help-topic/' + this.value,
                  {
                    data: data,
                    dataType: 'json',
                    success: function(json) {
                      $('#dynamic-form').empty().append(json.html);
                      $(document.head).append(json.media);
                    }
                  });">
            <option value="" selected="selected">&mdash; <?php echo __('Select a Help Topic');?> &mdash;</option>
            <?php
            if($topics=Topic::getPublicHelpTopics()) {
                foreach($topics as $id =>$name) {
                    echo sprintf('<option value="%d" %s>%s</option>',
                            $id, ($info['topicId']==$id)?'selected="selected"':'', $name);
                }
            } ?>
        </select>
        <div class="text-danger small"><?php echo $errors['topicId']; ?></div>
    </div>
    </div>
    <div id="dynamic-form">
        <?php
        $options = array('mode' => 'create');
        foreach ($forms as $form) {
            include(CLIENTINC_DIR . 'templates/dynamic-form.tmpl.php');
        } ?>
    </div>
    <div class="ticket-form-body">
    <?php
    if($cfg && $cfg->isCaptchaEnabled() && (!$thisclient || !$thisclient->isValid())) {
        if($_POST && $errors && !$errors['captcha'])
            $errors['captcha']=__('Please re-enter the text again');
        ?>
    <div class="mb-3 captchaRow">
        <label class="form-label required"><?php echo __('CAPTCHA Text');?>:</label>
        <div class="d-flex align-items-center gap-2">
            <span class="captcha"><img src="captcha.php" border="0"></span>
            <input class="form-control" style="width:100px;" id="captcha" type="text" name="captcha" size="6" autocomplete="off">
            <small class="text-muted"><?php echo __('Enter the text shown on the image.');?></small>
        </div>
        <div class="text-danger small"><?php echo $errors['captcha']; ?></div>
    </div>
    <?php
    } ?>
    </div>
  </div>
  <hr/>
  <div class="text-center mt-4">
        <button type="submit" class="btn btn-crear-ticket btn-lg px-5">🎫 <?php echo __('Create Ticket');?></button>
        <button type="reset" class="btn btn-reset btn-lg px-4 ms-2">↻ <?php echo __('Reset');?></button>
        <button type="button" class="btn btn-cancel btn-lg px-4 ms-2" onclick="
            $('.richtext').each(function() {
                var redactor = $(this).data('redactor');
                if (redactor && redactor.opts.draftDelete)
                    redactor.plugin.draft.deleteDraft();
            });
            window.location.href='index.php';">✕ <?php echo __('Cancel'); ?></button>
  </div>
</form>
