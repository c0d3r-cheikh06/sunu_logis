/**
 * JAVASCRIPT POUR LA PAGE DE RECHERCHE - SUNU-LOGIS
 * Gestion des filtres et interactions de recherche
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Gestion du changement de ville pour afficher les quartiers appropriés
    const villeSelect = document.getElementById('filter-ville');
    const quartierContainer = document.querySelector('.filter-group:has(select[name="quartier"])');
    
    if (villeSelect) {
        villeSelect.addEventListener('change', function() {
            const ville = this.value;
            
            // Si Dakar est sélectionné, afficher les quartiers de Dakar
            if (ville === 'Dakar' && quartierContainer) {
                quartierContainer.style.display = 'block';
            } else if (quartierContainer) {
                quartierContainer.style.display = 'none';
            }
        });
        
        // Initialisation au chargement
        if (villeSelect.value === 'Dakar' && quartierContainer) {
            quartierContainer.style.display = 'block';
        }
    }
    
    // Gestion des filtres par équipements
    const equipementCheckboxes = document.querySelectorAll('input[name="equipements[]"]');
    equipementCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            updateEquipementsCount();
        });
    });
    
    // Fonction pour compter les équipements sélectionnés
    function updateEquipementsCount() {
        const checkedCount = document.querySelectorAll('input[name="equipements[]"]:checked').length;
        const equipementsLabel = document.querySelector('label:has(+ .checkbox-group)');
        
        if (equipementsLabel && checkedCount > 0) {
            equipementsLabel.textContent = `Équipements (${checkedCount} sélectionnés)`;
        } else if (equipementsLabel) {
            equipementsLabel.textContent = 'Équipements';
        }
    }
    
    // Initialisation du compteur d'équipements
    updateEquipementsCount();
    
    // Validation du formulaire de recherche
    const searchForm = document.querySelector('.filters-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const budgetMin = document.querySelector('input[name="budget_min"]');
            const budgetMax = document.querySelector('input[name="budget_max"]');
            
            // Validation des budgets
            if (budgetMin && budgetMax && budgetMin.value && budgetMax.value) {
                const min = parseFloat(budgetMin.value);
                const max = parseFloat(budgetMax.value);
                
                if (min > max) {
                    e.preventDefault();
                    alert('Le budget minimum ne peut pas être supérieur au budget maximum');
                    budgetMin.focus();
                    return false;
                }
            }
        });
    }
    
    // Animation de chargement pour les cartes de logements
    const logementCards = document.querySelectorAll('.logement-card');
    logementCards.forEach(function(card, index) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(function() {
            card.style.transition = 'all 0.4s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 50); // Délai progressif pour chaque carte
    });
    
    // Gestion du tri des résultats (si ajouté)
    const sortSelect = document.getElementById('sort-results');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            const sortValue = this.value;
            const cardsContainer = document.querySelector('.logements-grid');
            const cards = Array.from(document.querySelectorAll('.logement-card'));
            
            cards.sort(function(a, b) {
                if (sortValue === 'prix-asc') {
                    const priceA = parseFloat(a.dataset.price || 0);
                    const priceB = parseFloat(b.dataset.price || 0);
                    return priceA - priceB;
                } else if (sortValue === 'prix-desc') {
                    const priceA = parseFloat(a.dataset.price || 0);
                    const priceB = parseFloat(b.dataset.price || 0);
                    return priceB - priceA;
                } else if (sortValue === 'note') {
                    const ratingA = parseFloat(a.dataset.rating || 0);
                    const ratingB = parseFloat(b.dataset.rating || 0);
                    return ratingB - ratingA;
                }
                return 0;
            });
            
            // Réorganiser les cartes
            cards.forEach(function(card) {
                cardsContainer.appendChild(card);
            });
        });
    }
    
    // Sauvegarde des critères de recherche dans localStorage
    const saveSearchCriteria = function() {
        const formData = new FormData(searchForm);
        const criteria = {};
        
        for (let [key, value] of formData.entries()) {
            if (key === 'equipements[]') {
                if (!criteria.equipements) {
                    criteria.equipements = [];
                }
                criteria.equipements.push(value);
            } else {
                criteria[key] = value;
            }
        }
        
        localStorage.setItem('lastSearchCriteria', JSON.stringify(criteria));
    };
    
    // Restauration des derniers critères de recherche
    const restoreSearchCriteria = function() {
        const savedCriteria = localStorage.getItem('lastSearchCriteria');
        
        if (savedCriteria && searchForm) {
            const criteria = JSON.parse(savedCriteria);
            
            for (let key in criteria) {
                if (key === 'equipements') {
                    criteria[key].forEach(function(value) {
                        const checkbox = searchForm.querySelector(`input[name="equipements[]"][value="${value}"]`);
                        if (checkbox) checkbox.checked = true;
                    });
                } else {
                    const input = searchForm.querySelector(`[name="${key}"]`);
                    if (input) input.value = criteria[key];
                }
            }
            
            updateEquipementsCount();
        }
    };
    
    // Bouton pour effacer les critères de recherche
    const clearFiltersBtn = document.getElementById('clear-filters');
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (searchForm) {
                searchForm.reset();
                updateEquipementsCount();
                localStorage.removeItem('lastSearchCriteria');
            }
        });
    }
    
    // Sauvegarde automatique lors de la soumission
    if (searchForm) {
        searchForm.addEventListener('submit', saveSearchCriteria);
    }
    
    // Gestion du bouton "Voir plus" pour les descriptions longues
    const cardDescriptions = document.querySelectorAll('.card-description');
    cardDescriptions.forEach(function(desc) {
        if (desc.scrollHeight > desc.clientHeight) {
            const readMoreBtn = document.createElement('a');
            readMoreBtn.href = '#';
            readMoreBtn.textContent = 'Lire plus';
            readMoreBtn.style.color = 'var(--primary-color)';
            readMoreBtn.style.fontSize = '14px';
            readMoreBtn.style.display = 'block';
            readMoreBtn.style.marginTop = '4px';
            
            readMoreBtn.addEventListener('click', function(e) {
                e.preventDefault();
                desc.style.display = 'block';
                desc.style.webkitLineClamp = 'unset';
                this.remove();
            });
            
            desc.parentElement.insertBefore(readMoreBtn, desc.nextSibling);
        }
    });
    
    // Mise en évidence des filtres actifs
    const highlightActiveFilters = function() {
        const filterInputs = searchForm.querySelectorAll('input, select');
        let activeCount = 0;
        
        filterInputs.forEach(function(input) {
            if (input.type === 'checkbox') {
                if (input.checked) activeCount++;
            } else if (input.value && input.value !== '') {
                activeCount++;
            }
        });
        
        const filtersHeader = document.querySelector('.filters-header h2');
        if (filtersHeader && activeCount > 0) {
            filtersHeader.textContent = `Filtres de Recherche (${activeCount} actifs)`;
        }
    };
    
    if (searchForm) {
        highlightActiveFilters();
    }
});

/**
 * Fonction pour formater un nombre en prix FCFA
 */
function formatPrice(price) {
    return new Intl.NumberFormat('fr-FR').format(price) + ' FCFA';
}

/**
 * Fonction pour mettre en favori un logement (à implémenter)
 */
function toggleFavorite(logementId, element) {
    // Cette fonction peut être implémentée pour ajouter/retirer des favoris
    console.log('Toggle favorite for logement:', logementId);
    
    // Animation visuelle
    element.classList.toggle('favorited');
    
    // Ici, vous pouvez ajouter une requête AJAX pour sauvegarder le favori
}

/**
 * Fonction pour partager un logement (à implémenter)
 */
function shareLogement(logementId) {
    const url = window.location.origin + '/logement.php?id=' + logementId;
    
    if (navigator.share) {
        navigator.share({
            title: 'Logement sur SUNU-LOGIS',
            text: 'Découvrez ce logement sur SUNU-LOGIS',
            url: url
        }).then(() => {
            console.log('Partage réussi');
        }).catch((error) => {
            console.log('Erreur de partage:', error);
            fallbackShare(url);
        });
    } else {
        fallbackShare(url);
    }
}

/**
 * Fallback pour le partage si l'API Web Share n'est pas disponible
 */
function fallbackShare(url) {
    // Copier le lien dans le presse-papiers
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            alert('Lien copié dans le presse-papiers !');
        });
    } else {
        prompt('Copiez ce lien :', url);
    }
}