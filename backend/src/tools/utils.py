"""Gemeinsame Hilfsfunktionen für Tools-Module."""

from typing import Callable, List, Optional, Tuple
import re


def convert_ids_to_codes(
    module_ids: List[str],
    get_module_full_details: Callable,
) -> List[str]:
    """Konvertiert numerische Modul-IDs oder Modulnamen zu Modul-Codes.
    
    Args:
        module_ids: Liste von Modul-IDs (numerisch), Modul-Codes oder Modulnamen
        get_module_full_details: Funktion zum Laden von Modul-Details
        
    Returns:
        Liste von Modul-Codes
    """
    if not module_ids:
        return module_ids
    
    from tools.module_tools import resolve_module_identifiers
    return resolve_module_identifiers(module_ids)


def filter_modules_and_calculate_ects(
    modules: List[dict],
    plan_module_ids: Optional[List[str]] = None,
    completed_module_ids: Optional[List[str]] = None,
) -> Tuple[List[Tuple], float, float]:
    """Filtert Module nach Plan und berechnet ECTS.
    
    Args:
        modules: Liste von Modul-Dicts
        plan_module_ids: IDs der geplanten Module (optional)
        completed_module_ids: IDs der abgeschlossenen Module (optional)
        
    Returns:
        Tuple aus:
        - module_rows: Liste von (code, name, uni, ects, done) Tuples
        - completed_ects: Summe der abgeschlossenen ECTS
        - planned_ects: Summe der geplanten ECTS
    """
    if completed_module_ids is None:
        completed_module_ids = []
    
    # Wenn kein Plan, alle Module anzeigen (nicht nur die erledigten)
    # if plan_module_ids is None and completed_module_ids:
    #     plan_module_ids = completed_module_ids.copy()
    
    completed_ects = 0
    planned_ects = 0
    module_rows = []
    
    for m in modules:
        code = m.get("module_code", "")
        name = m.get("module_name", m.get("name", "Unbekannt"))
        uni = m.get("origin_university", "") or ""
        ects = float(m.get("ects_credits") or 0)
        
        # Nur Module im Plan anzeigen (oder alle wenn kein Plan)
        if plan_module_ids and code not in plan_module_ids:
            continue
        
        done = code in (completed_module_ids or [])
        if done:
            completed_ects += ects
        planned_ects += ects
        module_rows.append((code, name, uni, ects, done))
    
    return module_rows, completed_ects, planned_ects
