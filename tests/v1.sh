#!/bin/bash
BASE=http://localhost:8000/api/v1
#--la liste des prets
curl -s $BASE/emprunts
curl -s $BASE/emprunts/1