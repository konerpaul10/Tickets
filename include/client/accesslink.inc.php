<?php
if(!defined('OSTCLIENTINC')) die('Access Denied');

$email=Format::input($_POST['lemail']?$_POST['lemail']:$_GET['e']);
$ticketid=Format::input($_POST['lticket']?$_POST['lticket']:$_GET['t']);

if ($cfg->isClientEmailVerificationRequired())
    $button = __("Email Access Link");
else
    $button = __("View Ticket");
?>
<h1><?php echo __('Check Ticket Status'); ?></h1>
<p><?php
echo __('Please provide your email address and a ticket number.');
if ($cfg->isClientEmailVerificationRequired())
    echo ' '.__('An access link will be emailed to you.');
else
    echo ' '.__('This will sign you in to view your ticket.');
?></p>
<form action="login.php" method="post" id="clientLogin" class="form-bootstrap">
    <?php csrf_token(); ?>
<div class="ticket-form-container">
    <div class="ticket-form-body">
    <div class="alert alert-danger" role="alert" style="<?php echo empty($errors['login']) ? 'display:none;' : ''; ?>">
        <strong><?php echo Format::htmlchars($errors['login']); ?></strong>
    </div>
    <div class="mb-3">
        <label class="form-label" for="email"><?php echo __('Email Address'); ?>:</label>
        <input class="form-control" id="email" placeholder="<?php echo __('e.g. john.doe@osticket.com'); ?>" type="email"
            name="lemail" size="30" value="<?php echo $email; ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="ticketno"><?php echo __('Ticket Number'); ?>:</label>
        <input class="form-control" id="ticketno" type="text" name="lticket" placeholder="<?php echo __('e.g. 051243'); ?>"
            size="30" value="<?php echo $ticketid; ?>">
    </div>
    <div class="d-grid gap-2">
        <button class="btn btn-ver-ticket btn-lg" type="submit">📋 <?php echo $button;?></button>
    </div>
    </div>
    <div class="ticket-form-body mt-4">
<?php if ($cfg && $cfg->getClientRegistrationMode() !== 'disabled') { ?>
        <div class="card bg-light">
            <div class="card-body">
                <h5 class="card-title"><?php echo __('Have an account with us?'); ?></h5>
                <a href="login.php" class="btn btn-signin-acceso">🔐 <?php echo __('Sign In'); ?></a>
                <?php
    if ($cfg->isClientRegistrationEnabled()) { ?>
                <p class="mt-2 mb-0">
                    <?php echo sprintf(__('or %s register for an account %s to access all your tickets.'),
                        '<a href="account.php?do=create">','</a>'); ?>
                </p>
                <?php
    }
}?>
            </div>
        </div>
    </div>
</div>
</form>
<br>
<p class="mt-3">
<?php
if ($cfg->getClientRegistrationMode() != 'disabled'
    || !$cfg->isClientLoginRequired()) {
    echo sprintf(
    __("If this is your first time contacting us or you've lost the ticket number, please %s open a new ticket %s"),
        '<a href="open.php">','</a>');
} ?>
</p>
