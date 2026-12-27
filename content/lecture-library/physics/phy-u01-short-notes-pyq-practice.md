# Physics and Measurement — Short Notes & Previous-Year Practice

**Content key:** phy-u01-short-notes-pyq-practice  
**Chapter key:** phy-u01-measurements  
**Syllabus baseline:** NEET UG 2026 official syllabus; provisional mapping for NEET UG 2027  
**Content type:** Short notes and paraphrased PYQ practice  
**Review status:** Draft; answer/source verification required before final publication

## Short notes

### 1. SI units at a glance

| Quantity | SI unit | Symbol |
|---|---|---|
| Length | metre | m |
| Mass | kilogram | kg |
| Time | second | s |
| Electric current | ampere | A |
| Temperature | kelvin | K |
| Amount of substance | mole | mol |
| Luminous intensity | candela | cd |

A derived unit is built from base units. For example:
- Velocity: m s⁻¹
- Acceleration: m s⁻²
- Force: N = kg m s⁻²
- Work/energy: J = kg m² s⁻²
- Pressure: Pa = kg m⁻¹ s⁻²

### 2. Dimensional formula quick list

| Quantity | Dimensional formula |
|---|---|
| Area | [L²] |
| Velocity | [LT⁻¹] |
| Acceleration | [LT⁻²] |
| Momentum | [MLT⁻¹] |
| Force | [MLT⁻²] |
| Work / energy | [ML²T⁻²] |
| Power | [ML²T⁻³] |
| Pressure / stress | [ML⁻¹T⁻²] |
| Density | [ML⁻³] |
| Gravitational constant G | [M⁻¹L³T⁻²] |
| Planck constant h | [ML²T⁻¹] |

### 3. Dimensional analysis

- Every term added or subtracted in a valid equation must have the same dimensions.
- Dimensions on the left and right sides must match.
- Dimensional analysis can test consistency and help derive a relation up to a dimensionless constant.
- It cannot determine numerical constants such as 2 or π, nor prove that an equation is physically correct.

### 4. Errors in measurement

For measured value x and accepted/reference value x₀:

- Absolute error: Δx = |x − x₀|
- Relative error: Δx / |x₀|
- Percentage error: (Δx / |x₀|) × 100%

For a quantity Q = AᵐBⁿ/Cᵖ, the maximum fractional error is:

ΔQ/Q = |m| ΔA/A + |n| ΔB/B + |p| ΔC/C

For multiplication and division, add the fractional errors. For powers, multiply the fractional error by the absolute value of the power.

### 5. Significant figures

- All non-zero digits are significant.
- Zeros between non-zero digits are significant.
- Leading zeros are not significant.
- Trailing zeros after a decimal point are significant.
- In multiplication/division, round to the least number of significant figures among the inputs.
- In addition/subtraction, round to the least precise decimal place.
- Keep extra digits during working; round only the final answer.

### 6. Measuring instruments

- Least count is the smallest measurement an instrument can resolve.
- Vernier callipers: least count = 1 main-scale division − 1 vernier-scale division.
- Screw gauge: least count = pitch / number of circular-scale divisions.
- Correct the observed reading for zero error before reporting the measurement.

## PYQ practice (paraphrased)

These are paraphrased versions of identifiable NEET previous-year questions. Wording and options have been rewritten for study use; the year tags identify the referenced exam. Confirm the final answer key against the relevant official NTA record when available.

### 1. Percentage error — NEET UG 2025

A quantity is calculated as P = a³b²/(c√d). The percentage errors in a, b, c and d are 1%, 3%, 2% and 4%, respectively. Find the maximum percentage error in P.

A. 10%  
B. 13%  
C. 15%  
D. 2%

**Answer: B — 13%**

**Solution:** Add the weighted percentage errors:
3(1) + 2(3) + 1(2) + ½(4) = 3 + 6 + 2 + 2 = 13%.

### 2. Dimensional homogeneity — NEET UG 2024

A force is expressed as F = αt² + βt, where α and β are constants. Which combination of α, β and t is dimensionless?

A. αβt  
B. αt/β  
C. βt/α  
D. αβ/t

**Answer: B — αt/β**

**Solution:** Since each term has dimensions of force, [α] = [F][T⁻²] and [β] = [F][T⁻¹]. Therefore [αt/β] = 1.

### 3. Resistance and measurement uncertainty — NEET UG 2024 Re-exam

A circuit measurement gives V = (200 ± 4) V and I = (20 ± 0.2) A. Find the resistance with its maximum absolute uncertainty.

A. (10 ± 0.1) Ω  
B. (10 ± 0.3) Ω  
C. (10 ± 0.8) Ω  
D. (10 ± 4.2) Ω

**Answer: B — (10 ± 0.3) Ω**

**Solution:** R = V/I = 200/20 = 10 Ω. For division, add relative errors: 4/200 + 0.2/20 = 0.02 + 0.01 = 0.03. Thus ΔR = 10 × 0.03 = 0.3 Ω.

### 4. Error in density — NEET UG 2023

A cylindrical wire has measured mass m, radius r and length l. Their percentage errors are 0.5%, 0.33% and 0.4%, respectively. Estimate the maximum percentage error in density.

A. 0.9%  
B. 1.2%  
C. 1.6%  
D. 2.0%

**Answer: C — approximately 1.6%**

**Solution:** Density ρ = m/(πr²l). Therefore percentage error = 0.5 + 2(0.33) + 0.4 = 1.56%, approximately 1.6%.

### 5. Changing fundamental quantities — NEET UG 2021

Suppose force F, acceleration A and time T are selected as fundamental quantities. Which expression gives the dimensions of energy?

A. [FAT]  
B. [FAT²]  
C. [FAT⁻¹]  
D. [FA⁻¹T]

**Answer: B — [FAT²]**

**Solution:** Energy = force × distance. Since acceleration = distance/time², distance = acceleration × time². Hence energy = F × A × T².

## Five-minute revision checklist

- Can you write all seven SI base units from memory?
- Can you distinguish units from dimensions?
- Can you derive the dimensions of force, work, power, pressure and density?
- Can you apply dimensional homogeneity to an equation?
- Can you calculate percentage error for products, quotients and powers?
- Can you apply significant-figure rules without rounding intermediate steps?
- Can you calculate least count and correct a zero error?

## Sources and attribution

- NEET UG 2025 and NEET UG 2024 question-topic/year cross-reference: https://www.pyqvault.com/questions/neet/physics/units-and-measurements
- NEET UG 2023 and NEET UG 2024 re-exam question-topic/year cross-reference: https://pyqs.wegenz.in/neet/physics/units-and-dimensions/
- NEET UG 2021 dimensional-analysis question cross-reference: https://www.prepwiser.in/neet/pyq-pdfs/physics/PrepWiser_Units-and-Measurements_NEET-PYQs.pdf
- Official NTA previous-year examination paper and answer-key archive: https://nta.ac.in/Downloads

**Editorial note:** This study sheet paraphrases question concepts rather than reproducing a commercial question bank. Year tags and answer explanations must receive a final subject-editor check before the material is marked reviewed.
