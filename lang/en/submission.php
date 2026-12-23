<?php

return [
    'page_title' => 'Lab Assignment Submission',
    'university' => 'Universitas Pelita Bangsa',
    'heading' => 'Lab',
    'heading_highlight' => 'Assignment Submission.',
    'description' => 'Upload your assignment files securely. Make sure the data matches your registered identity.',
    'accessed_by' => 'Accessed by hundreds of students.',

    // Success / Error
    'success_title' => 'Success!',
    'error_title' => 'Failed',

    // Form labels
    'label_name' => 'Full Name',
    'label_nim' => 'Student ID',
    'label_subject' => 'Subject',
    'label_module' => 'Module',
    'label_class' => 'Class',
    'label_file' => 'Assignment File',

    // Placeholders
    'placeholder_name' => 'John Doe',
    'placeholder_nim' => '312010...',
    'placeholder_subject' => 'Select Subject...',
    'placeholder_module' => 'Select Module...',
    'placeholder_class' => 'Select Class...',

    // Module description
    'task_info' => 'Assignment Info',
    'file_upload' => 'Assignment File',

    // Upload zone
    'upload_click' => 'Click to choose a file',
    'upload_max' => 'Max 20MB (PDF, ZIP, DOCX)',
    'file_ready' => 'Ready to send',
    'file_replace' => 'Replace',

    // File errors
    'file_required' => 'Please upload your assignment file.',
    'file_max' => 'The file may not be larger than 20MB.',
    'file_type' => 'The file must be a PDF, ZIP, or DOCX. For other formats, compress it into a ZIP first.',
    'too_many' => 'Too many submissions in a short time. Please wait a minute and try again.',

    // Group assignments
    'label_leader_name' => 'Leader Full Name',
    'label_leader_nim' => 'Leader Student ID',
    'group_title' => 'Group Details',
    'group_hint' => 'The leader submits this once for the whole group, :min to :max people including the leader. To revise, submit again with the same leader.',
    'label_group_name' => 'Group Name',
    'placeholder_group_name' => 'e.g. Group 3',
    'member' => 'Member',
    'member_name' => 'Member name',
    'member_nim' => 'Member student ID',
    'member_add' => 'Add member',
    'member_remove' => 'Remove member',
    'group_badge' => '(Group)',
    'group_name_required' => 'Please enter the group name.',
    'group_size' => 'A group must have :min to :max people including the leader, currently :count.',
    'group_size_range' => 'The maximum cannot be smaller than the minimum.',
    'group_nim_duplicate' => 'Student ID :nim is listed more than once.',
    'group_nim_taken' => 'Student ID :nim is already in another group for this module. For a revision, submit with the same leader. If this is a mistake, contact the lab admin.',
    'group_nim_unknown' => 'Student ID :nim is not a member of this group.',
    'group_not_allowed' => 'This is an individual assignment, so group details cannot be submitted.',
    'type_locked' => 'The submission type cannot be changed because assignments have already been submitted.',

    // Submit button
    'submit' => 'Submit Assignment Now',

    // Overlay
    'uploading_title' => 'Uploading Assignment...',
    'uploading_subtitle' => 'Uploading to Google Drive, please wait and do not close this page.',
    'uploading_progress' => 'Processing...',

    // JS module strings
    'loading_modules' => 'Loading modules...',
    'no_modules' => 'No modules available',
    'failed_modules' => 'Failed to load modules',
    'select_module' => 'Select Module...',
    'module_closed' => '(Closed)',
    'module_deadline' => 'Deadline:',
    'module_expired_msg' => '⛔ Deadline has passed! This module is closed.',
    'module_img_alt' => 'Assignment Image',
    'module_files' => 'Module Files',

    // Upload stages
    'stage_validating' => 'Validating data...',
    'stage_uploading' => 'Uploading to Google Drive...',
    'stage_saving' => 'Saving to database...',
    'stage_almost' => 'Almost done...',
];
