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

        // Extract sender email
        $from_header = $msg->headers->from;
        $from_email = rcube_utils::extract_email($from_header);

        if (!$from_email) {
            return $args; // nothing to search
        }

        // Search IMAP by sender email
        // Finds ALL emails from this sender (in current folder)
        $search_str = 'FROM "' . rcube_utils::quote($from_email) . '"';

        $uids = $imap->search(
            $imap->get_mailbox_name(),
            $search_str
        );

        // Build output HTML
        $thread_html = "<div id='threadview-container'><h3>Previous messages from {$from_email}</h3>";

        foreach ($uids->get() as $uid) {
            if ($uid == $msg->uid) continue; // skip current email

            $headers = $imap->get_headers($uid);
            $body = $imap->get_body($uid);

            // Clean up sender text
            $sender = htmlspecialchars($headers->from);
            $date = htmlspecialchars($headers->date);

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

        // Append conversation history to the email display
        $args['content'] .= $thread_html;

        return $args;
    }
}
