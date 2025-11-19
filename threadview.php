<?php

class threadview extends rcube_plugin
{
    public $task = 'mail';

    function init()
    {
        $this->add_hook('message_load', array($this, 'show_thread_messages'));
        $this->include_script('js/threadview.js');
        $this->include_stylesheet('styles.css');
    }

    function show_thread_messages($args)
    {
        $rcmail = rcmail::get_instance();
        $imap = $rcmail->get_storage();

        $msg = $args['object'];

        // --- Extract email safely ---
        $from_header = $msg->headers->from;

        // Try <email>
        $from_email = preg_replace('/.*<(.+?)>.*/', '$1', $from_header);

        // If not valid, use the raw header
        if (!filter_var($from_email, FILTER_VALIDATE_EMAIL)) {
            $from_email = trim($from_header);
        }

        if (!filter_var($from_email, FILTER_VALIDATE_EMAIL)) {
            return $args; // Still invalid, exit gracefully
        }

        // --- IMAP Search ---
        $search_str = 'FROM "' . rcube_utils::quote($from_email) . '"';

        $uids = $imap->search(
            $imap->get_mailbox_name(),
            $search_str
        );

        $uid_list = $uids->get();

        if (!is_array($uid_list) || empty($uid_list)) {
            return $args; // no messages
        }

        // Build HTML
        $thread_html = "<div id='threadview-container'><h3>Previous messages from {$from_email}</h3>";

        foreach ($uid_list as $uid) {
            if ($uid == $msg->uid) continue;

            $headers = $imap->get_headers($uid);
            $body = $imap->get_body($uid, null, true); // SAFE VERSION

            $sender = htmlspecialchars($headers->from);
            $date   = htmlspecialchars($headers->date);

            $thread_html .= "
                <div class='thread-message'>
                    <div class='thread-header'>
                        <strong>$sender</strong>
                        <span>$date</span>
                        <span class='toggle-thread'>Show/Hide</span>
                    </div>
                    <div class='thread-body' style='display:none;'>
                        " . nl2br(htmlspecialchars($body)) . "
                    </div>
                </div>
            ";
        }

        $thread_html .= "</div>";

        $args['content'] .= $thread_html;

        return $args;
    }
}
