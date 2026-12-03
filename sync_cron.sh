#!/bin/bash
# Sincroniza Laravel → conta_agent_v2 cada vez que se ejecuta
python3 /home/rodhdz/Desktop/proyects_conceptosmx_27/conta-agent-main_backend/migrate_from_laravel.py > /tmp/sync_log.txt 2>&1
