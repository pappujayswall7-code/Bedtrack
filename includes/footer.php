<footer>BedTrack — Hospital bed booking</footer>
<script src="<?php echo asset_url('/assets/js/script.js'); ?>"></script>
<script src="<?php echo asset_url('/assets/js/validation.js'); ?>"></script>
<?php if (!empty($extraJs)) foreach ($extraJs as $js): ?>
<script src="<?php echo asset_url('/assets/js/' . $js); ?>"></script>
<?php endforeach; ?>
</body>
</html>
