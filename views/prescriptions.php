<div class="head">
    <h1>Prescriptions</h1>
    <a class="button" href="/new">Write a prescription</a>
</div>
<table class="card">
    <thead>
        <tr><th>Patient reference</th><th class="num">Medicines</th><th class="num">Date</th></tr>
    </thead>
    <tbody>
        <?php foreach ($prescriptions as $rx): ?>
            <tr>
                <td><a href="/prescriptions/<?= $e($rx['id']) ?>/page"><?= $e($rx['patient_ref']) ?></a><small>Number <?= $e($rx['id']) ?></small></td>
                <td class="num"><?= $e($rx['medicines']) ?></td>
                <td class="num"><?= $e($date($rx['created_at'])) ?></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<p class="hint">The last 20. Use made-up patient references here, never real patient data.</p>
