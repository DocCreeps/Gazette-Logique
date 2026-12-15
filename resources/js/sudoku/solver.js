import { createSolver } from '../shared/solver.js';
import * as grid from './grid.js';

export function sudokuSolverComponent() {
    return createSolver(grid, 9);
}
