<div class="page-header">
    <div>
        <h1><?= e($heading) ?></h1>
        <div class="muted">Поля, позначені <span class="req">*</span>, обов’язкові.</div>
    </div>
</div>

<?php if ($error): ?>
    <div class="flash flash-error"><?= e($error) ?></div>
<?php endif; ?>
<div class="card form-card">
    <form method="post" action="<?= e($formUrl) ?>">
        <?= Csrf::field() ?>
        <div class="form-grid">
            <?php foreach ($spec['fields'] as $fName => $f): ?>
                <?php
                $value  = isset($values[$fName]) ? (string)$values[$fName] : '';
                $type   = $f['type'];
                $id     = 'fld_' . $fName;
                $wide   = ($type === 'text' && !empty($f['maxlength']) && $f['maxlength'] >= 100);
                $isReq  = !empty($f['required']);
                ?>
                <div class="form-row<?= $wide ? ' wide' : '' ?>">
                    <label for="<?= e($id) ?>"><?= e($f['label']) ?><?= $isReq ? ' <span class="req">*</span>' : '' ?></label>
                    <?php if ($type === 'select'): ?>
                        <select id="<?= e($id) ?>" name="<?= e($fName) ?>"<?= $isReq ? ' required' : '' ?>>
                            <option value="">— оберіть —</option>
                            <?php foreach ($options[$fName] as $optId => $optLabel): ?>
                                <option value="<?= e($optId) ?>"<?= ((string)$optId === $value) ? ' selected' : '' ?>><?= e($optLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <?php
                        $attrs = '';
                        if ($isReq)                       $attrs .= ' required';
                        if (!empty($f['maxlength']))      $attrs .= ' maxlength="' . (int)$f['maxlength'] . '"';
                        if (!empty($f['pattern']))        $attrs .= ' pattern="' . e($f['pattern']) . '"';
                        if (!empty($f['placeholder']))    $attrs .= ' placeholder="' . e($f['placeholder']) . '"';
                        if (isset($f['min']))             $attrs .= ' min="' . e($f['min']) . '"';
                        if (isset($f['max']))             $attrs .= ' max="' . e($f['max']) . '"';
                        if (isset($f['step']))            $attrs .= ' step="' . e($f['step']) . '"';
                        ?>
                        <input type="<?= e($type) ?>" id="<?= e($id) ?>" name="<?= e($fName) ?>" value="<?= e($value) ?>"<?= $attrs ?>>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Зберегти</button>
            <a class="btn btn-secondary" href="<?= e($backUrl) ?>">Скасувати</a>
        </div>
    </form>
</div>