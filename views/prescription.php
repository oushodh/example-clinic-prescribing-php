<a class="back" href="/">All prescriptions</a>
<h1>Prescription <?= $e($rx['id']) ?></h1>
<section class="card pad">
    <dl>
        <div><dt>Patient reference</dt><dd><?= $e($rx['patient_ref']) ?></dd></div>
        <div><dt>Date</dt><dd><?= $e($date($rx['created_at'])) ?></dd></div>
    </dl>
</section>
<?php foreach ($rx['lines'] as $line): $medicine = $medicines[$line['uuid']] ?? null ?>
    <section class="card pad">
        <h2><?= $e($line['product_name']) ?></h2>
        <h3>The doctor's words</h3>
        <dl>
            <div><dt>Dose</dt><dd><?= $e($line['dose']) ?></dd></div>
            <?php if ($line['directions'] !== ''): ?>
                <div><dt>Directions</dt><dd><?= $e($line['directions']) ?></dd></div>
            <?php endif ?>
        </dl>
        <h3>About the medicine</h3>
        <?php if ($medicine): ?>
            <dl>
                <?php foreach ($medicine->facts() as $name => $value): ?>
                    <div><dt><?= $e($name) ?></dt><dd><?= $e($value) ?></dd></div>
                <?php endforeach ?>
            </dl>
        <?php else: ?>
            <p>Medicine details are not available right now.</p>
        <?php endif ?>
    </section>
<?php endforeach ?>
