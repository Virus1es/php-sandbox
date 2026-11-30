<div class="output-stream"><h3>Стандартный вывод <span>stdout</span></h3><pre id="stdout">{{ isset($run) && $run->stdout !== '' ? $run->stdout : '—' }}</pre></div>
<div class="output-stream"><h3>Ошибки <span>stderr</span></h3><pre id="stderr">{{ isset($run) && $run->stderr !== '' ? $run->stderr : '—' }}</pre></div>
<div class="panel-footer metrics"><span>Код возврата <strong id="exit-code">{{ $run->exit_code ?? '—' }}</strong></span><span>Время <strong id="duration">{{ isset($run) ? $run->duration_ms.' мс' : '—' }}</strong></span></div>
