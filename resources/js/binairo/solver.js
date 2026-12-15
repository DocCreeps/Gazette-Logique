import { createSolver } from '../shared/solver.js';
import * as grid from './grid.js';

export function binairoSolverComponent(initialSize = 6) {
    return {
        ...createSolver(grid, initialSize),

        selectCell(index) {
            if (this.selectedIndex === index) {
                const current = this.initialCells[index];
                if (current === -1) this.inputDigit(0);
                else if (current === 0) this.inputDigit(1);
                else this.eraseCell();
                return;
            }
            this.selectedIndex = index;
        },

        applyResized(payload) {
            this.size = payload.size;
            this.selectedIndex = 0;
            this.clearAll();
        },
    };
}
