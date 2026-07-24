<div class="wrap">
    <h1><?php echo esc_html__('HR Leave Manager', 'wp-hr-leave-manager'); ?></h1>

    <?php if (isset($_GET['created'])): ?>
        <div class="notice notice-success"><p><?php echo esc_html__('Leave request created.', 'wp-hr-leave-manager'); ?></p></div>
    <?php elseif (isset($_GET['approved'])): ?>
        <div class="notice notice-success"><p><?php echo esc_html__('Request approved.', 'wp-hr-leave-manager'); ?></p></div>
    <?php elseif (isset($_GET['rejected'])): ?>
        <div class="notice notice-warning"><p><?php echo esc_html__('Request rejected.', 'wp-hr-leave-manager'); ?></p></div>
    <?php elseif (isset($_GET['error'])): ?>
        <div class="notice notice-error"><p><?php echo esc_html(urldecode($_GET['error'])); ?></p></div>
    <?php endif; ?>

    <div class="postbox">
        <h2 class="hndle"><?php echo esc_html__('New Leave Request', 'wp-hr-leave-manager'); ?></h2>
        <div class="inside">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('hr_lm_create_request', 'hr_lm_nonce'); ?>
                <input type="hidden" name="action" value="hr_lm_create_request">

                <table class="form-table">
                    <tr>
                        <th><label for="emp"><?php echo esc_html__('Employee', 'wp-hr-leave-manager'); ?></label></th>
                        <td>
                            <select name="employee_id" id="emp" required>
                                <option value="">—</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo esc_attr($emp->id); ?>"><?php echo esc_html($emp->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="type"><?php echo esc_html__('Leave Type', 'wp-hr-leave-manager'); ?></label></th>
                        <td>
                            <select name="leave_type" id="type" required>
                                <option value="vacation"><?php echo esc_html__('Vacation', 'wp-hr-leave-manager'); ?></option>
                                <option value="sick"><?php echo esc_html__('Sick', 'wp-hr-leave-manager'); ?></option>
                                <option value="personal"><?php echo esc_html__('Personal', 'wp-hr-leave-manager'); ?></option>
                                <option value="maternity"><?php echo esc_html__('Maternity/Paternity', 'wp-hr-leave-manager'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="start"><?php echo esc_html__('Start Date', 'wp-hr-leave-manager'); ?></label></th>
                        <td><input type="date" name="start_date" id="start" required></td>
                    </tr>
                    <tr>
                        <th><label for="end"><?php echo esc_html__('End Date', 'wp-hr-leave-manager'); ?></label></th>
                        <td><input type="date" name="end_date" id="end" required></td>
                    </tr>
                    <tr>
                        <th><label for="notes"><?php echo esc_html__('Notes', 'wp-hr-leave-manager'); ?></label></th>
                        <td><textarea name="notes" id="notes" rows="3" class="large-text"></textarea></td>
                    </tr>
                </table>

                <?php submit_button(__('Create Request', 'wp-hr-leave-manager'), 'primary', 'submit', false); ?>
            </form>
        </div>
    </div>

    <div class="postbox">
        <h2 class="hndle"><?php echo esc_html__('Status Overview', 'wp-hr-leave-manager'); ?></h2>
        <div class="inside">
            <table class="widefat fixed striped">
                <thead>
                    <tr><th><?php echo esc_html__('Status', 'wp-hr-leave-manager'); ?></th><th><?php echo esc_html__('Count', 'wp-hr-leave-manager'); ?></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($counts as $status => $count): ?>
                        <tr><td><?php echo esc_html(ucfirst($status)); ?></td><td><?php echo esc_html($count); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="postbox">
        <h2 class="hndle"><?php echo esc_html__('Pending Approvals', 'wp-hr-leave-manager'); ?></h2>
        <div class="inside">
            <?php if (empty($pendingRequests)): ?>
                <p><?php echo esc_html__('None.', 'wp-hr-leave-manager'); ?></p>
            <?php else: ?>
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__('Employee', 'wp-hr-leave-manager'); ?></th>
                            <th><?php echo esc_html__('Type', 'wp-hr-leave-manager'); ?></th>
                            <th><?php echo esc_html__('Dates', 'wp-hr-leave-manager'); ?></th>
                            <th><?php echo esc_html__('Days', 'wp-hr-leave-manager'); ?></th>
                            <th><?php echo esc_html__('Actions', 'wp-hr-leave-manager'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingRequests as $req):
                            $emp = $employeeRepo->findById((int) $req['employee_id']);
                            $name = $emp ? $emp->name : '#' . $req['employee_id'];
                        ?>
                        <tr>
                            <td><?php echo esc_html($name); ?></td>
                            <td><?php echo esc_html(ucfirst($req['leave_type'])); ?></td>
                            <td><?php echo esc_html($req['start_date'] . ' — ' . $req['end_date']); ?></td>
                            <td><?php echo esc_html($req['days']); ?></td>
                            <td>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline">
                                    <?php wp_nonce_field('hr_lm_approve_' . $req['id'], 'hr_lm_nonce'); ?>
                                    <input type="hidden" name="action" value="hr_lm_approve_request">
                                    <input type="hidden" name="request_id" value="<?php echo esc_attr($req['id']); ?>">
                                    <button type="submit" class="button button-primary"><?php echo esc_html__('Approve', 'wp-hr-leave-manager'); ?></button>
                                </form>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline">
                                    <?php wp_nonce_field('hr_lm_reject_' . $req['id'], 'hr_lm_nonce'); ?>
                                    <input type="hidden" name="action" value="hr_lm_reject_request">
                                    <input type="hidden" name="request_id" value="<?php echo esc_attr($req['id']); ?>">
                                    <button type="submit" class="button button-secondary"><?php echo esc_html__('Reject', 'wp-hr-leave-manager'); ?></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
