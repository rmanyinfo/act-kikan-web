@echo off
chcp 65001 > nul
rem Web予約の API は基幹と同じ（kikan\api）。基幹の 1_APIを起動.bat をそのまま動かす。
rem 基幹の API をもう起動しているときは、これは要らない（2_画面を起動.bat だけでよい）。
call "%~dp0..\kikan\1_APIを起動.bat"
