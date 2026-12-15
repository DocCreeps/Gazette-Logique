export const emptyCell = 0;
export const digitKeys = '123456789';

export function parse(gridStr) {
    const clean = (gridStr || '').padEnd(81, '0').slice(0, 81);
    return Array.from(clean, (ch) => {
        const n = Number(ch);
        return Number.isInteger(n) && n >= 1 && n <= 9 ? n : 0;
    });
}

export function serialize(cells) {
    return cells.map((v) => (v >= 1 && v <= 9 ? String(v) : '0')).join('');
}

function getBoxIndex(row, col) {
    return Math.floor(row / 3) * 3 + Math.floor(col / 3);
}

export function conflicts(cells) {
    const conflictSet = new Set();

    const checkUnit = (indices) => {
        const seen = new Map();
        for (const idx of indices) {
            const val = cells[idx];
            if (val === 0) continue;
            if (seen.has(val)) {
                conflictSet.add(seen.get(val));
                conflictSet.add(idx);
            } else {
                seen.set(val, idx);
            }
        }
    };

    for (let i = 0; i < 9; i++) {
        const rowIndices = [];
        const colIndices = [];
        const boxIndices = [];
        const boxStartR = Math.floor(i / 3) * 3;
        const boxStartC = (i % 3) * 3;

        for (let j = 0; j < 9; j++) {
            rowIndices.push(i * 9 + j);
            colIndices.push(j * 9 + i);
            boxIndices.push((boxStartR + Math.floor(j / 3)) * 9 + (boxStartC + (j % 3)));
        }

        checkUnit(rowIndices);
        checkUnit(colIndices);
        checkUnit(boxIndices);
    }

    return conflictSet;
}

export function computeCandidates(cells, index) {
    if (cells[index] !== 0) return [];
    const r = Math.floor(index / 9);
    const c = index % 9;
    const br = Math.floor(r / 3) * 3;
    const bc = Math.floor(c / 3) * 3;
    const used = new Set();

    for (let i = 0; i < 9; i++) {
        used.add(cells[r * 9 + i]);
        used.add(cells[i * 9 + c]);
        used.add(cells[(br + Math.floor(i / 3)) * 9 + (bc + (i % 3))]);
    }

    const candidates = [];
    for (let d = 1; d <= 9; d++) {
        if (!used.has(d)) candidates.push(d);
    }
    return candidates;
}

export function arePeers(first, second) {
    if (first === null || first === second) return false;
    const r1 = Math.floor(first / 9);
    const c1 = first % 9;
    const r2 = Math.floor(second / 9);
    const c2 = second % 9;
    return r1 === r2 || c1 === c2 || getBoxIndex(r1, c1) === getBoxIndex(r2, c2);
}
