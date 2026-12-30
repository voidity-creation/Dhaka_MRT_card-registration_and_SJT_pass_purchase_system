<?php
// FEATURE 01: the passenger form fields. Also used by feature 02.
// Needs $values (field name => value) and $lockNid (true when the NID is fixed).
$type = field($values, 'type') ?: 'General';
?>
<div class="fields">
    <div><label for="nid">NID</label><input id="nid" name="nid" inputmode="numeric" maxlength="17" required value="<?= h(field($values, 'nid')) ?>"<?= $lockNid ? ' readonly' : '' ?>><p class="hint">10, 13 or 17 digits</p></div>
    <div><label for="first_name">First name</label><input id="first_name" name="first_name" maxlength="50" required value="<?= h(field($values, 'first_name')) ?>"></div>
    <div><label for="last_name">Last name</label><input id="last_name" name="last_name" maxlength="50" required value="<?= h(field($values, 'last_name')) ?>"></div>
    <div><label for="dob">Date of birth</label><input id="dob" type="date" name="dob" max="<?= date('Y-m-d') ?>" required value="<?= h(field($values, 'dob')) ?>"></div>
    <div><label for="phones">Phone numbers</label><input id="phones" name="phones" required placeholder="01712345678, 01812345678" value="<?= h(field($values, 'phones')) ?>"><p class="hint">Separate several numbers with commas</p></div>
    <div><label for="email">Email (optional)</label><input id="email" type="email" name="email" maxlength="100" value="<?= h(field($values, 'email')) ?>"></div>
</div>
<fieldset>
    <legend>Address (optional)</legend>
    <div class="fields">
        <div><label for="house_no">House no</label><input id="house_no" name="house_no" maxlength="20" value="<?= h(field($values, 'house_no')) ?>"></div>
        <div><label for="road">Road</label><input id="road" name="road" maxlength="50" value="<?= h(field($values, 'road')) ?>"></div>
        <div><label for="area">Area</label><input id="area" name="area" maxlength="50" value="<?= h(field($values, 'area')) ?>"></div>
        <div><label for="city">City</label><input id="city" name="city" maxlength="50" value="<?= h(field($values, 'city')) ?>"></div>
    </div>
</fieldset>
<fieldset>
    <legend>Passenger type</legend>
    <div class="choices">
        <label><input type="radio" name="type" value="General"<?= $type === 'General' ? ' checked' : '' ?>>General</label>
        <label><input type="radio" id="type-student" name="type" value="Student"<?= $type === 'Student' ? ' checked' : '' ?>>Student</label>
        <label><input type="radio" id="type-fighter" name="type" value="Freedom Fighter"<?= $type === 'Freedom Fighter' ? ' checked' : '' ?>>Freedom Fighter</label>
    </div>
    <p class="hint">Students and Freedom Fighters get a discount on single journey tickets.</p>
    <div class="fields only-student" style="margin-top:14px">
        <div><label for="institution_name">Institution name</label><input id="institution_name" name="institution_name" maxlength="100" value="<?= h(field($values, 'institution_name')) ?>"></div>
        <div><label for="student_id_no">Student ID number</label><input id="student_id_no" name="student_id_no" maxlength="30" value="<?= h(field($values, 'student_id_no')) ?>"></div>
        <div><label for="id_valid_until">Student ID valid until</label><input id="id_valid_until" type="date" name="id_valid_until" value="<?= h(field($values, 'id_valid_until')) ?>"></div>
    </div>
    <div class="fields only-fighter" style="margin-top:14px">
        <div><label for="certificate_no">Certificate number</label><input id="certificate_no" name="certificate_no" maxlength="50" value="<?= h(field($values, 'certificate_no')) ?>"></div>
    </div>
</fieldset>
