<?php
/*
 * Helper -- Dzongkha Number format
 */

namespace Application\View\Helper;

use Laminas\View\Helper\AbstractHelper;

class DzNumberHelper extends AbstractHelper
{
    public function __invoke($number)
    {
        $eng = ['0','1','2','3','4','5','6','7','8','9'];
        $dz  = ['༠','༡','༢','༣','༤','༥','༦','༧','༨','༩'];

        return str_replace($eng, $dz, (string)$number);
    }
}