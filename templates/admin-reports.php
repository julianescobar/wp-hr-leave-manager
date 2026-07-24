<div class="wrap">
    <h1><?php echo esc_html__('Leave Consumption Report', 'wp-hr-leave-manager'); ?></h1>

    <form method="get" class="wp-filter">
        <input type="hidden" name="page" value="hr-leave-reports">

        <label><?php echo esc_html__('Employee', 'wp-hr-leave-manager'); ?>:
            <select name="employee_id">
                <option value=""><?php echo esc_html__('All', 'wp-hr-leave-manager'); ?></option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?php echo esc_attr($emp->id); ?>" <?php selected($employeeId, $emp->id); ?>><?php echo esc_html($emp->name); ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label><?php echo esc_html__('Type', 'wp-hr-leave-manager'); ?>:
            <select name="leave_type">
                <option value=""><?php echo esc_html__('All', 'wp-hr-leave-manager'); ?></option>
                <?php foreach (['vacation', 'sick', 'personal', 'maternity'] as $t): ?>
                    <option value="<?php echo esc_attr($t); ?>" <?php selected($leaveType, $t); ?>><?php echo esc_html(ucfirst($t)); ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label><?php echo esc_html__('From', 'wp-hr-leave-manager'); ?>: <input type="date" name="date_from" value="<?php echo esc_attr($dateFrom ?? ''); ?>"></label>
        <label><?php echo esc_html__('To', 'wp-hr-leave-manager'); ?>: <input type="date" name="date_to" value="<?php echo esc_attr($dateTo ?? ''); ?>"></label>

        <button type="submit" class="button"><?php echo esc_html__('Filter', 'wp-hr-leave-manager'); ?></button>
    </form>

    <br>

    <table class="widefat fixed striped">
        <thead>
            <tr><th><?php echo esc_html__('Employee ID', 'wp-hr-leave-manager'); ?></th><th><?php echo esc_html__('Type', 'wp-hr-leave-manager'); ?></th><th><?php echo esc_html__('Status', 'wp-hr-leave-manager'); ?></th><th><?php echo esc_html__('Days', 'wp-hr-leave-manager'); ?></th><th><?php echo esc_html__('Requests', 'wp-hr-leave-manager'); ?></th></tr>
        </thead>
        <tbody>
            <?php if (empty($reportData)): ?>
                <tr><td colspan="5"><?php echo esc_html__('No data.', 'wp-hr-leave-manager'); ?></td></tr>
            <?php else: foreach ($reportData as $row): ?>
                <tr>
                    <td><?php echo esc_html($row->employee_id); ?></td>
                    <td><?php echo esc_html(ucfirst($row->leave_type)); ?></td>
                    <td><?php echo esc_html(ucfirst($row->status)); ?></td>
                    <td><?php echo esc_html($row->total_days); ?></td>
                    <td><?php echo esc_html($row->total_requests); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
