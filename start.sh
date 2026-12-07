#!/bin/sh
# PRS prototips: palaiž iebūvēto PHP serveri (nepieciešams PHP 8.x)
cd "$(dirname "$0")"
echo "Prototips pieejams: http://localhost:8000"
php -S localhost:8000 -t public
