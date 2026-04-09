<?php
/*
 * Helper -- FlashMessenger View Helper
 * chophel@athang.com 
 */
namespace Application\View\Helper;
use Laminas\View\Helper\AbstractHelper;
use Laminas\Mvc\Plugin\FlashMessenger\FlashMessenger;

class FlashMessage extends AbstractHelper
{  
    public function __invoke()
    {
        $flashMessenger = $this->getView()->plugin('flashMessenger');
        if ($flashMessenger->hasMessages()) {
            $flashMessages = $flashMessenger->getMessages();
            foreach ($flashMessages as $message) {
                $title = substr($message, 0, strpos($message, '^'));
                $msg = strlen($title) > 0 ? substr($message, strpos($message, '^') + 1) : $message;
                $title = strlen($title) > 0 ? $title : 'error';
                $display_title = ucfirst($title);
                echo <<<EOF
<script type="text/javascript">
    toastr.options = {
        "closeButton": true,
        "positionClass": "toast-bottom-right",
        "onclick": null,
        "showDuration": "1000",
        "hideDuration": "1000",
        "timeOut": "8000",
        "extendedTimeOut": "1000",
        "showEasing": "swing",
        "hideEasing": "linear",
        "showMethod": "fadeIn",
        "hideMethod": "fadeOut"
    }
    toastr.$title("$msg", "$display_title");
</script>
EOF;
            }
        }
    }
}