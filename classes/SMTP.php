<?php
/**
 * Basit SMTP E-posta Gönderici
 */
class SMTP {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;
    private $socket;
    
    public function __construct($host, $port = 587, $username = '', $password = '', $encryption = 'tls') {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->encryption = $encryption;
    }
    
    public function send($from, $fromName, $to, $subject, $message) {
        try {
            // Socket bağlantısı
            $host = $this->encryption === 'ssl' ? 'ssl://' . $this->host : $this->host;
            $this->socket = @fsockopen($host, $this->port, $errno, $errstr, 30);
            
            if (!$this->socket) {
                return false;
            }
            
            // SMTP komutları
            $this->readResponse();
            $this->sendCommand("EHLO " . $this->host);
            
            // TLS başlat
            if ($this->encryption === 'tls') {
                $this->sendCommand("STARTTLS");
                stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $this->sendCommand("EHLO " . $this->host);
            }
            
            // Kimlik doğrulama
            if (!empty($this->username)) {
                $this->sendCommand("AUTH LOGIN");
                $this->sendCommand(base64_encode($this->username));
                $this->sendCommand(base64_encode($this->password));
            }
            
            // E-posta gönder
            $this->sendCommand("MAIL FROM: <" . $from . ">");
            $this->sendCommand("RCPT TO: <" . $to . ">");
            $this->sendCommand("DATA");
            
            // E-posta içeriği
            $emailContent = "From: " . $fromName . " <" . $from . ">\r\n";
            $emailContent .= "To: <" . $to . ">\r\n";
            $emailContent .= "Subject: " . $subject . "\r\n";
            $emailContent .= "MIME-Version: 1.0\r\n";
            $emailContent .= "Content-Type: text/html; charset=UTF-8\r\n";
            $emailContent .= "\r\n";
            $emailContent .= $message . "\r\n";
            $emailContent .= ".\r\n";
            
            fwrite($this->socket, $emailContent);
            $this->readResponse();
            
            $this->sendCommand("QUIT");
            fclose($this->socket);
            
            return true;
        } catch (Exception $e) {
            if ($this->socket) {
                fclose($this->socket);
            }
            return false;
        }
    }
    
    private function sendCommand($command) {
        fwrite($this->socket, $command . "\r\n");
        return $this->readResponse();
    }
    
    private function readResponse() {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }
}

