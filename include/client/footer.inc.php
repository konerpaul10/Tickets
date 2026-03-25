        </div>
    </div>
    <div id="footer">
        <p><?php echo __('Copyright &copy;'); ?> <?php echo date('Y'); ?> <?php
        echo Format::htmlchars('SENECA'); ?> - <?php echo __('All rights reserved.'); ?></p>
        <a id="poweredBy" href="https://seneca-corp.com/" target="_blank" style="display: block; width: fit-content; margin: 20px auto; background: none; height: auto;"><img src="<?php echo ROOT_PATH; ?>seneca1.png" alt="SENECA" style="height:60px;vertical-align:middle;" /></a>
    </div>
<div id="overlay"></div>
<div id="loading">
    <div class="spinner"></div>
    <h4><?php echo __('Procesando su solicitud');?></h4>
    <p><?php echo __('Un momento, por favor...');?></p>
</div>
<?php
if (($lang = Internationalization::getCurrentLanguage()) && $lang != 'en_US') { ?>
    <script type="text/javascript" src="<?php echo ROOT_PATH; ?>ajax.php/i18n/<?php
        echo $lang; ?>/js"></script>
<?php } ?>
<script type="text/javascript">
    getConfig().resolve(<?php
        include INCLUDE_DIR . 'ajax.config.php';
        $api = new ConfigAjaxAPI();
        print $api->client(false);
    ?>);
</script>
</body>
</html>
