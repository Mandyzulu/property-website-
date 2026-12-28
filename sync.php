<?php
require 'store.php';header('Content-Type: application/json');
if(!owner_id()){http_response_code(401);echo json_encode(['signed_in'=>false]);exit;}
echo json_encode(['version'=>client_sync_hash()]);
