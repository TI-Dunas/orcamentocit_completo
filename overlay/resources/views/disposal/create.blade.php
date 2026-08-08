@extends('layouts.app')

@section('title', 'Nova Ordem de Descarte')

@section('content')
    <h1 class="h3 mb-4">Cadastrar Máquina(s) para Descarte</h1>

    <div class="bg-white p-4 rounded shadow-sm" style="max-width: 640px;">
        <form action="{{ route('disposal.store') }}" method="POST" id="disposalForm">
            @csrf

            <div class="mb-4">
                <label for="disposal_date" class="form-label fw-bold">Data do Descarte</label>
                <input type="date" name="disposal_date" id="disposal_date" class="form-control"
                       value="{{ old('disposal_date') }}" required>
                <div class="form-text">Aplicada a todas as máquinas cadastradas nesta ordem.</div>
            </div>

            <div class="mb-3">
                <label for="technician_name" class="form-label fw-bold">Técnico Responsável pelo Descarte</label>
                <input type="text" name="technician_name" id="technician_name" class="form-control"
                       value="{{ old('technician_name') }}" placeholder="Nome do técnico">
                <div class="form-text">Aparece como assinatura no relatório em PDF desta ordem.</div>
            </div>

            <div class="mb-4">
                <label for="disposal_company" class="form-label fw-bold">Empresa que Efetua o Descarte</label>
                <input type="text" name="disposal_company" id="disposal_company" class="form-control"
                       value="{{ old('disposal_company') }}" placeholder="Nome da empresa">
                <div class="form-text">Aparece como assinatura no relatório em PDF desta ordem.</div>
            </div>

            <div id="machinesContainer">
                <div class="machine-block border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="h6 mb-0 machine-title">Máquina 1</h3>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-machine d-none">Remover</button>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nome / Modelo</label>
                        <input type="text" name="machines[0][name]" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Descrição</label>
                        <textarea name="machines[0][description]" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Motivo do Descarte</label>
                        <textarea name="machines[0][reason]" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Valor</label>
                        <input type="number" step="0.01" min="0" name="machines[0][value]" class="form-control" placeholder="0,00">
                    </div>
                </div>
            </div>

            <button type="button" id="addMachineBtn" class="btn btn-outline-success mb-3">+ Adicionar outra máquina</button>
            <br>
            <button type="submit" class="btn btn-success">Cadastrar</button>
        </form>
    </div>

    <script>
        let machineIndex = 1;

        document.getElementById('addMachineBtn').addEventListener('click', () => {
            const container = document.getElementById('machinesContainer');
            const block = document.createElement('div');
            block.className = 'machine-block border rounded p-3 mb-3';
            block.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 mb-0 machine-title">Máquina ${machineIndex + 1}</h3>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-machine">Remover</button>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nome / Modelo</label>
                    <input type="text" name="machines[${machineIndex}][name]" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Descrição</label>
                    <textarea name="machines[${machineIndex}][description]" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">Motivo do Descarte</label>
                    <textarea name="machines[${machineIndex}][reason]" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">Valor</label>
                    <input type="number" step="0.01" min="0" name="machines[${machineIndex}][value]" class="form-control" placeholder="0,00">
                </div>
            `;
            container.appendChild(block);
            machineIndex++;
            updateMachineBlocks();
        });

        document.getElementById('machinesContainer').addEventListener('click', (e) => {
            if (e.target.classList.contains('remove-machine')) {
                e.target.closest('.machine-block').remove();
                updateMachineBlocks();
            }
        });

        function updateMachineBlocks() {
            const blocks = document.querySelectorAll('.machine-block');
            blocks.forEach((block, idx) => {
                block.querySelector('.machine-title').textContent = 'Máquina ' + (idx + 1);
                const btn = block.querySelector('.remove-machine');
                btn.classList.toggle('d-none', blocks.length <= 1);
            });
        }
    </script>
@endsection
