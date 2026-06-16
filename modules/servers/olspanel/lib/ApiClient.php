<?php

namespace OLSP;

class API
{
    private $baseUrl;
    private $username;
    private $password;

     public function __construct(array $params)
    {
        $host = rtrim($params['serverhostname'], '/');
        $port = $params['serverport'] ?? '443'; // WHMCS "Port" config option
        $this->baseUrl = 'https://'.$host . ':' . $port;      // Include port in base URL

        $this->username = $params['serverusername'];
        $this->password = $params['serverpassword'];

        if (empty($this->baseUrl)) {
            throw new \Exception('Base URL not configured in WHMCS server settings.');
        }
    }

    public function post($endpoint, array $data)
    {  $postText = http_build_query($data);
        $ch = curl_init();
        
        
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
         curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
       
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

        // Header-based authentication using only username/password
        $headers = [
            'username: ' . $this->username,
            'password: ' . $this->password,
        ];

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception('CURL Error: ' . $error);
        }

        $decoded = json_decode($response, true);
        
        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON response: ' . $response);
        }

        return $decoded;
    }
    
    
    
    
 
    
}
