<?php
/**
 * NTA NEET syllabus — subjects, units, chapters.
 * weightage = approximate share of NEET questions (admin-editable).
 * Format per chapter: [ name, summary, weightage, difficulty, ncert_pages ]
 */

function syllabus_subjects(): array
{
    return [
        [
            'name' => 'Physics', 'slug' => 'physics', 'icon' => 'atom', 'color' => '#2f6bff', 'tint' => '#e8efff',
            'exam_tag' => '45 questions · 180 marks',
            'blurb' => 'Mechanics, thermodynamics, electrodynamics, optics and modern physics.',
            'units' => [
                ['Mechanics', 'ME', [
                    ['Unit and Dimensions', 'Measurement, errors, significant figures and dimensional analysis.', 2.5, 'easy', '1'],
                    ['Motion in a Straight Line', 'Kinematics graphs, uniform and non-uniform acceleration, equations of motion.', 4, 'easy', '2'],
                    ['Projectile Motion', 'Horizontal and vertical components, range, maximum height, time of flight.', 4, 'medium', '3'],
                    ['Laws of Motion', 'Newton\'s laws, friction, circular motion, banking and pseudo force.', 7, 'medium', '4-5'],
                    ['Work, Energy and Power', 'Work-energy theorem, conservative forces, potential energy, collisions.', 6, 'medium', '6'],
                    ['Rotational Motion', 'Moment of inertia, torque, angular momentum, rolling motion.', 7, 'hard', '7'],
                    ['Gravitation', 'Kepler\'s laws, gravitational potential energy, satellites, escape velocity.', 5, 'medium', '8'],
                    ['Mechanical Properties of Solids', 'Stress, strain, Young\'s modulus, elastic energy, Hooke\'s law.', 2, 'easy', '9'],
                    ['Mechanical Properties of Fluids', 'Pressure, Pascal\'s law, Bernoulli\'s theorem, viscosity, surface tension.', 4, 'medium', '10'],
                    ['Thermal Properties of Matter', 'Calorimetry, conduction, convection, radiation, Newton\'s law of cooling.', 2, 'easy', '11'],
                ]],
                ['Thermodynamics & Kinetic Theory', 'ME-2', [
                    ['Temperature and Heat', 'Thermal expansion, specific heat, latent heat, calorimetry problems.', 2, 'easy', '11'],
                    ['Thermodynamics', 'First law, PV diagrams, cycles, Carnot engine, entropy.', 4, 'medium', '12'],
                    ['Kinetic Theory of Gases', 'Pressure of an ideal gas, rms speed, degrees of freedom, mean free path.', 3, 'medium', '13'],
                ]],
                ['Waves and Oscillations', 'ME-3', [
                    ['Oscillations', 'SHM, spring-block systems, energy in SHM, damped and forced oscillations.', 4, 'medium', '14'],
                    ['Waves', 'Wave equation, superposition, standing waves, beats, Doppler effect.', 4, 'medium', '15'],
                ]],
                ['Electrodynamics', 'EL', [
                    ['Electric Charges and Fields', 'Coulomb\'s law, electric field, dipole, Gauss\'s law and applications.', 4, 'medium', '1'],
                    ['Electrostatic Potential and Capacitance', 'Potential, equipotential surfaces, capacitors, energy storage, dielectrics.', 5, 'medium', '2'],
                    ['Current Electricity', 'Ohm\'s law, Kirchhoff, Wheatstone bridge, potentiometer, meter bridge.', 6, 'medium', '3'],
                    ['Moving Charges and Magnetism', 'Biot-Savart, Ampere\'s law, force on conductors, galvanometer, magnetic dipole.', 5, 'medium', '4'],
                    ['Magnetism and Matter', 'Bar magnet, magnetic intensity, dia/para/ferromagnetism, earth\'s magnetism.', 1.5, 'easy', '5'],
                    ['Electromagnetic Induction', 'Faraday\'s and Lenz\'s laws, motional EMF, self and mutual inductance.', 5, 'medium', '6'],
                    ['Alternating Current', 'Phasors, LCR circuits, resonance, power factor, transformers.', 3.5, 'medium', '7'],
                ]],
                ['Optics and Modern Physics', 'OP', [
                    ['Electromagnetic Waves', 'Displacement current, spectrum, energy density, pressure of EM waves.', 1.5, 'easy', '8'],
                    ['Ray Optics and Optical Instruments', 'Reflection, refraction, total internal reflection, lenses, prisms, microscopes, telescopes.', 6, 'medium', '9'],
                    ['Wave Optics', 'Huygens principle, interference, Young\'s double slit, diffraction, polarisation.', 4, 'medium', '10'],
                    ['Dual Nature of Radiation and Matter', 'Photoelectric effect, de Broglie waves, Davison-Germer experiment.', 3, 'easy', '11'],
                    ['Atoms', 'Rutherford and Bohr models, hydrogen spectrum, spectral series.', 2.5, 'easy', '12'],
                    ['Nuclei', 'Nuclear binding energy, mass defect, radioactivity, half-life, fission and fusion.', 3, 'medium', '13'],
                ]],
                ['Electronic Devices', 'ED', [
                    ['Semiconductor Electronics', 'p-n junction, diodes, rectifiers, transistors as amplifiers and switches, logic gates.', 4, 'medium', '14'],
                    ['Experimental Skills & Instruments', 'Vernier callipers, screw gauge, optics and electricity practicals, error analysis.', 2, 'easy', '—'],
                ]],
            ],
        ],
        [
            'name' => 'Chemistry', 'slug' => 'chemistry', 'icon' => 'flask', 'color' => '#0f9d6e', 'tint' => '#e2f6ee',
            'exam_tag' => '45 questions · 180 marks',
            'blurb' => 'Physical, inorganic and organic chemistry — NCERT line by line.',
            'units' => [
                ['Physical Chemistry I', 'PC-1', [
                    ['Some Basic Concepts of Chemistry', 'Mole concept, stoichiometry, empirical and molecular formulae, equivalent weight.', 4, 'easy', '1'],
                    ['Structure of the Atom', 'Quantum numbers, orbitals, electronic configuration, Bohr model, de Broglie.', 4, 'medium', '2'],
                    ['States of Matter', 'Gas laws, ideal and real gases, van der Waals equation, liquid drop and viscosity.', 3, 'easy', '5'],
                    ['Chemical Thermodynamics', 'Enthalpy, Hess law, entropy, Gibbs energy, spontaneous processes, bond enthalpy.', 3, 'medium', '6'],
                    ['Solutions', 'Concentration terms, Raoult law, colligative properties, van Hoff factor, osmosis.', 4, 'medium', '2'],
                ]],
                ['Physical Chemistry II', 'PC-2', [
                    ['Equilibrium', 'Ionic equilibrium, pH, buffers, solubility product, Le Chatelier principle.', 5, 'hard', '7'],
                    ['Redox Reactions', 'Oxidation number, balancing redox, oxidation and reduction, disproportionation.', 2, 'easy', '8'],
                    ['Electrochemistry', 'Cell EMF, Nernst equation, conductivity, Kohlrausch law, batteries and corrosion.', 4, 'medium', '3'],
                    ['Chemical Kinetics', 'Rate law, order and molecularity, Arrhenius equation, half-life, collision theory.', 4, 'medium', '4'],
                    ['Surface Chemistry', 'Adsorption, colloids, emulsions, catalysts, zeta potential, micelles.', 2, 'easy', '5'],
                ]],
                ['Inorganic Chemistry I', 'IC-1', [
                    ['Classification of Elements & Periodicity', 'Modern periodic law, atomic radii, ionisation enthalpy, electron gain enthalpy, trends.', 3, 'easy', '3'],
                    ['Chemical Bonding and Molecular Structure', 'VSEPR, hybridisation, MOT, bond parameters, hydrogen bonding, dipole moment.', 5, 'hard', '4'],
                    ['Hydrogen and its Compounds', 'Position of hydrogen, hydrides, water, hydrogen peroxide, heavy water.', 1.5, 'easy', '9'],
                    ['The s-Block Elements', 'Group 1 and 2 properties, compounds of sodium and calcium, anomalies of lithium.', 2, 'easy', '10'],
                    ['The p-Block Elements', 'Group 13 to 18 trends, important compounds, inert pair effect, catenation.', 4, 'medium', '11'],
                ]],
                ['Inorganic Chemistry II', 'IC-2', [
                    ['The d- and f-Block Elements', 'Transition metal properties, oxidation states, colour, magnetic behaviour, lanthanoids.', 3, 'medium', '8'],
                    ['Coordination Compounds', 'Ligands, nomenclature, isomerism, VBT and CFT, stability and applications.', 4, 'medium', '9'],
                    ['General Principles of Isolation of Elements', 'Concentration of ores, thermodynamics of reduction, electrolytic and refining methods.', 1.5, 'easy', '6'],
                    ['Environmental Chemistry (Chemistry)', 'Pollution chemistry, ozone depletion, water quality parameters, green chemistry.', 1, 'easy', '14'],
                ]],
                ['Organic Chemistry I', 'OC-1', [
                    ['Organic Chemistry: Some Basic Principles', 'IUPAC, isomerism, electronic effects, intermediates, purification and qualitative analysis.', 4, 'medium', '12'],
                    ['Hydrocarbons', 'Alkanes, alkenes, alkynes, aromatics, Markovnikov, ozonolysis, directing effects.', 5, 'hard', '13'],
                    ['Haloalkanes and Haloarenes', 'SN1 and SN2, elimination, Grignard reagent, names of important reactions.', 3, 'medium', '10'],
                    ['Alcohols, Phenols and Ethers', 'Acidity order, dehydration, Williamson synthesis, Kolbe and Reimer-Tiemann.', 3, 'medium', '11'],
                    ['Aldehydes, Ketones and Carboxylic Acids', 'Nucleophilic addition, aldol, Cannizzaro, acidity order, derivatives and conversions.', 4, 'hard', '12'],
                ]],
                ['Organic Chemistry II', 'OC-2', [
                    ['Amines', 'Basicity order, diazonium salts and their reactions, tests for amines.', 3, 'medium', '13'],
                    ['Biomolecules', 'Carbohydrates, amino acids, proteins, enzymes, vitamins, nucleic acids.', 3, 'easy', '14'],
                    ['Polymers', 'Types of polymerisation, addition and condensation polymers, biodegradable polymers.', 1.5, 'easy', '15'],
                    ['Chemistry in Everyday Life', 'Drugs, detergents, artificial sweeteners, antioxidants, antacids, antimicrobials.', 1.5, 'easy', '16'],
                ]],
            ],
        ],
        [
            'name' => 'Botany', 'slug' => 'botany', 'icon' => 'leaf', 'color' => '#178a3c', 'tint' => '#e3f6e6',
            'exam_tag' => '45 questions · 180 marks',
            'blurb' => 'The plant kingdom from cell to ecosystem — pure NCERT territory.',
            'units' => [
                ['The Living World & Plant Form', 'BT-1', [
                    ['The Living World', 'Taxonomy, nomenclature, herbarium, botanical gardens, taxonomic keys.', 1, 'easy', '1'],
                    ['Biological Classification', 'Five kingdoms, Archaebacteria, viruses, viroids, lichens.', 2, 'easy', '2'],
                    ['Morphology of Flowering Plants', 'Root, stem, leaf, inflorescence, flower, fruit — descriptions and modifications.', 5, 'medium', '5'],
                    ['Anatomy of Flowering Plants', 'Tissue systems, secondary growth, stomata, vascular bundles.', 4, 'medium', '6'],
                ]],
                ['Cell: Structure & Function', 'BT-2', [
                    ['Cell: The Unit of Life', 'Organelles, endomembrane system, ribosomes, cytoskeleton, inclusion.', 4, 'easy', '8'],
                    ['Cell Cycle and Cell Division', 'Mitosis, meiosis, checkpoints, phases, significance of division.', 4, 'medium', '10'],
                ]],
                ['Plant Physiology', 'BT-3', [
                    ['Transport in Plants', 'Diffusion, active transport, water potential, transpiration, ascent of sap.', 4, 'medium', '11'],
                    ['Photosynthesis in Higher Plants', 'Light and dark reactions, C3 and C4 pathways, photorespiration, factors.', 6, 'hard', '13'],
                    ['Respiration in Plants', 'Glycolysis, Krebs cycle, ETC, respiratory quotient, fermentation.', 4, 'medium', '14'],
                    ['Plant Growth and Development', 'Phytohormones, photoperiodism, vernalisation, seed dormancy, movements.', 4, 'medium', '15'],
                    ['Mineral Nutrition', 'Essential elements, deficiency symptoms, nitrogen cycle, hydroponics.', 2.5, 'easy', '12'],
                ]],
                ['Reproduction in Plants', 'BT-4', [
                    ['Sexual Reproduction in Flowering Plants', 'Flower, pollen, embryo sac, double fertilisation, seed, apomixis.', 6, 'medium', '2'],
                    ['Plant Kingdom', 'Algae, bryophytes, pteridophytes, gymnosperms, angiosperms, economic importance.', 3, 'easy', '3'],
                ]],
                ['Genetics and Evolution', 'BT-5', [
                    ['Principles of Inheritance and Variation', 'Mendel\'s laws, linkage, polygenic inheritance, mutations, genetic disorders.', 7, 'hard', '5'],
                    ['Molecular Basis of Inheritance', 'DNA, replication, transcription, translation, lac operon, Human Genome Project.', 7, 'hard', '6'],
                    ['Evolution', 'Origin of life, natural selection, evidence, Hardy-Weinberg, human evolution.', 4, 'medium', '7'],
                ]],
                ['Ecology and Environment', 'BT-6', [
                    ['Organisms and Populations', 'Habitat, niche, population attributes, interactions, growth models.', 4, 'medium', '13'],
                    ['Ecosystem', 'Productivity, energy flow, trophic levels, ecological pyramids, nutrient cycling.', 4, 'easy', '14'],
                    ['Biodiversity and Conservation', 'Patterns, importance, loss, in-situ and ex-situ conservation, hotspots.', 3.5, 'easy', '15'],
                    ['Environmental Issues', 'Air and water pollution, greenhouse effect, ozone depletion, waste management.', 2.5, 'easy', '16'],
                ]],
            ],
        ],
        [
            'name' => 'Zoology', 'slug' => 'zoology', 'icon' => 'dna', 'color' => '#b0271f', 'tint' => '#fdeae6',
            'exam_tag' => '45 questions · 180 marks',
            'blurb' => 'Human physiology plus animal tissue, reproduction, genetics and biotech.',
            'units' => [
                ['Structural Organisation in Animals', 'ZO-1', [
                    ['Animal Tissues', 'Epithelial, connective, muscular and neural tissues with examples.', 2.5, 'easy', '1'],
                    ['Organ and Organ Systems in Animals', 'Cockroach, earthworm and frog — anatomy and physiology.', 1.5, 'easy', '2'],
                ]],
                ['Human Physiology', 'ZO-2', [
                    ['Breathing and Exchange of Gases', 'Respiratory volumes, transport of gases, regulation of respiration.', 4, 'medium', '17'],
                    ['Body Fluids and Circulation', 'Blood, lymph, cardiac cycle, ECG, double circulation, disorders.', 5, 'medium', '18'],
                    ['Excretory Products and their Elimination', 'Nephron, urine formation, micturition, osmoregulation, disorders.', 4, 'medium', '19'],
                    ['Locomotion and Movement', 'Muscle types, sarcomere, sliding filament, joint and skeletal disorders.', 4, 'medium', '20'],
                    ['Neural Control and Coordination', 'Neuron, nerve impulse, CNS, PNS, eye, ear, reflex arc.', 5, 'hard', '21'],
                    ['Chemical Coordination and Integration', 'Endocrine glands, hormone actions, feedback, disorders, hormone chemistry.', 4, 'medium', '22'],
                    ['Digestion and Absorption', 'Alimentary canal, digestive enzymes, absorption, disorders.', 4.5, 'medium', '16'],
                ]],
                ['Reproduction', 'ZO-3', [
                    ['Reproductive Health', 'Birth control, MTP, ART, STIs, infertility, reproductive health care.', 3.5, 'easy', '4'],
                    ['Human Reproduction', 'Male and female systems, gametogenesis, pregnancy, embryonic development, lactation.', 6, 'medium', '3'],
                    ['Human Health and Disease', 'Immunity, AIDS, cancer, health and disease, drugs and alcohol abuse.', 5, 'easy', '8'],
                ]],
                ['Genetics and Evolution (Animals)', 'ZO-4', [
                    ['Evolution (Animal Focus)', 'Selective breeder, industrial depression, Darwinism, speciation.', 3, 'medium', '7'],
                    ['Principles of Inheritance — Genetics Numericals', 'Pedigree analysis, blood groups, sex linkage, deviations from Mendel.', 3.5, 'hard', '5'],
                ]],
                ['Biotechnology', 'ZO-5', [
                    ['Biotechnology: Principles and Processes', 'Restriction enzymes, vectors, competence, transformation, PCR.', 5, 'hard', '11'],
                    ['Biotechnology and its Applications', 'Bt crops, transgenic animals, RNAi, gene therapy, molecular diagnosis.', 4, 'medium', '12'],
                ]],
                ['Diversity & Ecology (Animals)', 'ZO-6', [
                    ['Animal Kingdom', 'Non-chordates and chordates, basis of classification, examples.', 3, 'easy', '4'],
                    ['Ecology — Population and Ecosystem Applications', 'Population interactions, ecosystem services, biodiversity in animals.', 3, 'medium', '13-14'],
                ]],
            ],
        ],
    ];
}

/**
 * One "short note" seed per chapter: a genuine 3-line starter written for the chapter,
 * which the admin (or you) expands into full revision notes.
 */
function chapter_note_stub(string $name, string $summary): string
{
    return "What NTA asks: " . rtrim($summary, '.') . ".\n"
        . "Read the NCERT chapter once, mark every line that has a name, number, example or exception — NEET asks directly from those lines.\n"
        . "Then solve the previous-year questions for this chapter in Practice; a score below 70% means you re-read, not re-solve.\n\n"
        . "Tip: this note is a placeholder for YOUR notes. Write the formulas, exceptions and diagrams in your own hand in the Admin panel — the chapters you write yourself are the chapters you remember.";
}
