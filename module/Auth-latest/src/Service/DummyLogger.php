<?php
/**
 * Dummy Logger - PSR-3 compliant no-op logger
 */

namespace Auth\Service;

class DummyLogger
{
    protected $logFile;

    public function __construct($logFile = null)
    {
        $this->logFile = $logFile ?? __DIR__ . '/../logs/auth.log';
    }

    protected function writeLog($level, $message, array $context = [])
    {
        $entry = date('Y-m-d H:i:s') . " [$level] $message";
        if (!empty($context)) {
            $entry .= ' ' . json_encode($context);
        }
        $entry .= "\n";
        file_put_contents($this->logFile, $entry, FILE_APPEND);
    }

    public function emergency($message, array $context = []): void { $this->writeLog('EMERGENCY', $message, $context); }
    public function alert($message, array $context = []): void { $this->writeLog('ALERT', $message, $context); }
    public function critical($message, array $context = []): void { $this->writeLog('CRITICAL', $message, $context); }
    public function error($message, array $context = []): void { $this->writeLog('ERROR', $message, $context); }
    public function warning($message, array $context = []): void { $this->writeLog('WARNING', $message, $context); }
    public function notice($message, array $context = []): void { $this->writeLog('NOTICE', $message, $context); }
    public function info($message, array $context = []): void { $this->writeLog('INFO', $message, $context); }
    public function debug($message, array $context = []): void { $this->writeLog('DEBUG', $message, $context); }
    public function log($level, $message, array $context = []): void { $this->writeLog(strtoupper($level), $message, $context); }
}
