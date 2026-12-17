<div class="page-header">
    <div>
        <h1>Нове замовлення</h1>
        <div class="muted">Поля, позначені <span class="req">*</span>, обов’язкові. Вартість і знижку розрахує база даних.</div>
    </div>
</div>
<?php if ($error): ?>
    <div class="flash flash-error"><?= e($error) ?></div>
<?php endif; ?>
<div class="card form-card">
    <form method="post" action="<?= e($formUrl) ?>">
        <?= Csrf::field() ?>
        <div class="form-grid">
            <div class="form-row wide">
                <label for="fld_ClientId">Клієнт <span class="req">*</span></label>
                <select id="fld_ClientId" name="ClientId" required>
                    <option value="">— оберіть —</option>
                    <?php foreach ($options['ClientId'] as $optId => $optLabel): ?>
                        <option value="<?= e($optId) ?>"<?= ((string)$optId === (string)$values['ClientId']) ? ' selected' : '' ?>><?= e($optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="hint">Немає клієнта в списку? Спершу додайте його в розділі «Клієнти».</span>
            </div>
            <div class="form-row wide">
                <label for="fld_TourId">Тур <span class="req">*</span></label>
                <select id="fld_TourId" name="TourId" required>
                    <option value="">— оберіть —</option>
                    <?php foreach ($options['TourId'] as $optId => $optLabel): ?>
                        <option value="<?= e($optId) ?>"<?= ((string)$optId === (string)$values['TourId']) ? ' selected' : '' ?>><?= e($optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="hint">Показано лише тури, у яких є вільні місця.</span>
            </div>
            <div class="form-row">
                <label for="fld_EmployeeId">Співробітник <span class="req">*</span></label>
                <select id="fld_EmployeeId" name="EmployeeId" required>
                    <option value="">— оберіть —</option>
                    <?php foreach ($options['EmployeeId'] as $optId => $optLabel): ?>
                        <option value="<?= e($optId) ?>"<?= ((string)$optId === (string)$values['EmployeeId']) ? ' selected' : '' ?>><?= e($optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label for="fld_DiscountId">Знижка</label>
                <select id="fld_DiscountId" name="DiscountId">
                    <option value="">— без знижки —</option>
                    <?php foreach ($options['DiscountId'] as $optId => $optLabel): ?>
                        <option value="<?= e($optId) ?>"<?= ((string)$optId === (string)$values['DiscountId']) ? ' selected' : '' ?>><?= e($optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="hint">Діє лише в межах дат знижки.</span>
            </div>
            <div class="form-row">
                <label for="fld_OrderDate">Дата оформлення <span class="req">*</span></label>
                <input type="date" id="fld_OrderDate" name="OrderDate" value="<?= e($values['OrderDate']) ?>" required>
            </div>
            <div class="form-row">
                <label for="fld_PeopleCount">Кількість людей <span class="req">*</span></label>
                <input type="number" id="fld_PeopleCount" name="PeopleCount" value="<?= e($values['PeopleCount']) ?>"
                       min="1" max="100" step="1" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Оформити замовлення</button>
            <a class="btn btn-secondary" href="<?= e($backUrl) ?>">Скасувати</a>
        </div>
    </form>
</div>